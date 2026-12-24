<?php

namespace App\Services\Authorization;

use App\Enums\GlobalBypassPermission;
use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Permission\ProjectScopeResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Central scope-aware authorization helper enforcing D-04 and D-05.
 *
 * - Global role assignments live under `project_id = 0` (`GLOBAL_SCOPE_ID`).
 * - Project role assignments live under `project_id = <positive project id>`.
 * - Switching scope always clears Spatie's cached Eloquent relations on the User
 *   model before and after the callback so permissions never leak across scopes.
 * - Super Admin bypass is strictly limited to `GlobalBypassPermission` and is
 *   always audited when exercised.
 */
final class PermissionScopeService
{
    public function __construct(
        private readonly PermissionRegistrar $registrar,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runInScope(int $scopeId, callable $callback, ?User $user = null): mixed
    {
        if ($scopeId < ProjectScopeResolver::GLOBAL_SCOPE_ID) {
            throw new InvalidArgumentException('Permission scope ID must be zero (global) or a positive project ID.');
        }

        $previousScope = $this->registrar->getPermissionsTeamId();
        $this->registrar->setPermissionsTeamId($scopeId);
        $this->flushUserRelations($user);

        try {
            return $callback();
        } finally {
            $this->registrar->setPermissionsTeamId($previousScope);
            $this->flushUserRelations($user);
        }
    }

    public function hasGlobalPermission(User $user, PermissionKey|string $permission): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $permissionName = $permission instanceof PermissionKey ? $permission->value : $permission;

        return $this->runInScope(
            ProjectScopeResolver::GLOBAL_SCOPE_ID,
            fn (): bool => $user->checkPermissionTo($permissionName),
            $user,
        );
    }

    public function hasProjectPermission(User $user, int $projectId, PermissionKey|string $permission): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $this->assertProjectId($projectId);
        $permissionName = $permission instanceof PermissionKey ? $permission->value : $permission;

        // Global-only administrative permissions can never be satisfied via a project role.
        if (PermissionKey::isGlobalOnly($permissionName)) {
            return false;
        }

        return $this->runInScope(
            $projectId,
            fn (): bool => $user->checkPermissionTo($permissionName),
            $user,
        );
    }

    /**
     * Defense-in-depth project authorization check requiring:
     * 1. Active user account
     * 2. Active `project_members` row on the project (D-26)
     * 3. Matching permission granted inside that exact project scope (D-04)
     */
    public function hasActiveProjectPermission(User $user, Project $project, PermissionKey|string $permission): bool
    {
        if (! $project->hasActiveMember($user)) {
            return false;
        }

        return $this->hasProjectPermission($user, (int) $project->getKey(), $permission);
    }

    public function hasRoleInGlobalScope(User $user, string $roleName): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $this->runInScope(
            ProjectScopeResolver::GLOBAL_SCOPE_ID,
            fn (): bool => $user->hasRole($roleName),
            $user,
        );
    }

    public function hasRoleInProjectScope(User $user, int $projectId, string $roleName): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $this->assertProjectId($projectId);

        return $this->runInScope(
            $projectId,
            fn (): bool => $user->hasRole($roleName),
            $user,
        );
    }

    /**
     * Evaluate whether a user may exercise a D-05 explicitly enumerated global
     * Super Admin bypass (optionally targeting a specific project scope).
     *
     * Every successful bypass is written to `audit_logs`.
     *
     * @param  array<string, mixed>  $context
     */
    public function authorizeGlobalBypass(
        User $user,
        PermissionKey|GlobalBypassPermission|string $permission,
        ?int $projectId = null,
        ?Model $subject = null,
        array $context = [],
    ): bool {
        if (! $user->is_active) {
            return false;
        }

        $permissionName = $permission instanceof \BackedEnum ? $permission->value : $permission;

        // Hard allowlist: only the 8 confirmed D-05 permissions may ever bypass.
        if (! GlobalBypassPermission::allows($permissionName)) {
            return false;
        }

        if ($projectId !== null) {
            $this->assertProjectId($projectId);
        }

        $allowed = $this->hasGlobalPermission($user, $permissionName);

        if ($allowed) {
            $this->auditLogger->log(
                action: 'auth.global_bypass_used',
                subject: $subject,
                newValues: array_merge($context, [
                    'permission' => $permissionName,
                    'target_project_id' => $projectId,
                ]),
                actor: $user,
            );
        }

        return $allowed;
    }

    /**
     * Return global roles currently assigned to the user (`project_id = 0`).
     *
     * @return Collection<int, Role>
     */
    public function globalRolesFor(User $user): Collection
    {
        return $this->runInScope(
            ProjectScopeResolver::GLOBAL_SCOPE_ID,
            fn (): Collection => $user->roles()->get(),
            $user,
        );
    }

    /**
     * Return project roles currently assigned to the user for a given project.
     *
     * @return Collection<int, Role>
     */
    public function projectRolesFor(User $user, int $projectId): Collection
    {
        $this->assertProjectId($projectId);

        return $this->runInScope(
            $projectId,
            fn (): Collection => $user->roles()->get(),
            $user,
        );
    }

    /**
     * Synchronize roles in the global scope (`project_id = 0`).
     *
     * @param  list<Role|int|string>  $roles
     */
    public function syncGlobalRoles(User $user, array $roles): void
    {
        $resolved = $this->resolveRoles($roles, allowGlobalOnly: true, allowProjectTemplates: false);

        $this->runInScope(
            ProjectScopeResolver::GLOBAL_SCOPE_ID,
            function () use ($user, $resolved): void {
                $user->syncRoles($resolved);
            },
            $user,
        );
    }

    /**
     * Synchronize roles within a specific project scope (`project_id >= 1`).
     * Global-only roles (such as Super Admin) are explicitly rejected.
     *
     * @param  list<Role|int|string>  $roles
     */
    public function syncProjectRoles(User $user, int $projectId, array $roles): void
    {
        $this->assertProjectId($projectId);

        $resolved = $this->resolveRoles($roles, allowGlobalOnly: false, allowProjectTemplates: true, projectId: $projectId);

        $this->runInScope(
            $projectId,
            function () use ($user, $resolved): void {
                $user->syncRoles($resolved);
            },
            $user,
        );
    }

    /**
     * @param  list<Role|int|string>  $roles
     * @return list<Role>
     */
    private function resolveRoles(
        array $roles,
        bool $allowGlobalOnly,
        bool $allowProjectTemplates,
        ?int $projectId = null,
    ): array {
        $resolved = [];

        foreach ($roles as $role) {
            if ($role instanceof Role) {
                $model = $role;
            } elseif (is_int($role) || (is_string($role) && ctype_digit($role))) {
                $model = Role::query()->findOrFail((int) $role);
            } else {
                $model = Role::query()
                    ->where('name', $role)
                    ->where('guard_name', 'web')
                    ->orderByRaw(
                        'CASE WHEN project_id = ? THEN 0 WHEN project_id IS NULL THEN 1 ELSE 2 END',
                        [$allowGlobalOnly ? ProjectScopeResolver::GLOBAL_SCOPE_ID : ($projectId ?? -1)],
                    )
                    ->firstOrFail();
            }

            $roleProjectId = $model->getAttribute('project_id');

            if ($roleProjectId === ProjectScopeResolver::GLOBAL_SCOPE_ID && ! $allowGlobalOnly) {
                throw new InvalidArgumentException("Global-only role [{$model->name}] cannot be assigned inside a project scope.");
            }

            if ($roleProjectId === null && ! $allowProjectTemplates) {
                throw new InvalidArgumentException("Role template [{$model->name}] is not permitted in this scope.");
            }

            if ($roleProjectId !== null && $roleProjectId !== ProjectScopeResolver::GLOBAL_SCOPE_ID && $roleProjectId !== $projectId) {
                throw new InvalidArgumentException("Role [{$model->name}] belongs to a different project scope.");
            }

            $resolved[] = $model;
        }

        return $resolved;
    }

    private function assertProjectId(int $projectId): void
    {
        if ($projectId <= ProjectScopeResolver::GLOBAL_SCOPE_ID) {
            throw new InvalidArgumentException('Project ID must be a positive integer.');
        }
    }

    private function flushUserRelations(?User $user): void
    {
        if ($user !== null) {
            $user->unsetRelation('roles');
            $user->unsetRelation('permissions');
        }
    }
}

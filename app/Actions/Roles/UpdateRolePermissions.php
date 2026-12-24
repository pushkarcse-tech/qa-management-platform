<?php

namespace App\Actions\Roles;

use App\Enums\PermissionKey;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Support\Permission\ProjectScopeResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class UpdateRolePermissions
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly PermissionRegistrar $registrar,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Toggle a single permission on a role while enforcing D-05 separation between
     * global roles (`project_id = 0`) and project-template roles (`project_id = NULL`).
     */
    public function toggle(User $actor, Role $role, string $permissionName): Role
    {
        if (! $this->scopeService->hasGlobalPermission($actor, PermissionKey::ROLE_MANAGE)) {
            throw new AuthorizationException('You are not authorized to manage role permissions.');
        }

        if (! in_array($permissionName, PermissionKey::values(), true)) {
            throw ValidationException::withMessages([
                'permission' => __('Unknown permission key.'),
            ]);
        }

        $isGlobalRole = $role->getAttribute('project_id') === ProjectScopeResolver::GLOBAL_SCOPE_ID;
        $isGlobalPermission = PermissionKey::isGlobalOnly($permissionName);

        if ($isGlobalRole && ! $isGlobalPermission) {
            throw ValidationException::withMessages([
                'permission' => __('Global roles cannot be granted project content permissions (D-05).'),
            ]);
        }

        if (! $isGlobalRole && $isGlobalPermission) {
            throw ValidationException::withMessages([
                'permission' => __('Project-template roles cannot be granted global administrative permissions (D-05).'),
            ]);
        }

        $permission = Permission::query()
            ->where('name', $permissionName)
            ->where('guard_name', 'web')
            ->firstOrFail();

        return DB::transaction(function () use ($actor, $role, $permission, $permissionName): Role {
            $oldPermissions = $role->permissions()->orderBy('name')->pluck('name')->all();

            if (in_array($permissionName, $oldPermissions, true)) {
                $role->revokePermissionTo($permission);
                $action = 'role.permission_revoked';
            } else {
                $role->givePermissionTo($permission);
                $action = 'role.permission_granted';
            }

            $this->registrar->forgetCachedPermissions();

            $newPermissions = $role->permissions()->orderBy('name')->pluck('name')->all();

            $this->auditLogger->log(
                action: $action,
                subject: $role,
                oldValues: ['role' => $role->name, 'permissions' => $oldPermissions],
                newValues: ['role' => $role->name, 'permissions' => $newPermissions, 'toggled' => $permissionName],
                actor: $actor,
            );

            return $role;
        });
    }
}

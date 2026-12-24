<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Support\Permission\ProjectScopeResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

final class AssignGlobalRoles
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<int>  $globalRoleIds
     */
    public function handle(User $actor, User $target, array $globalRoleIds): User
    {
        $roleIds = array_values(array_unique(array_map('intval', $globalRoleIds)));

        if ($roleIds !== []) {
            $validRoles = Role::query()
                ->whereIn('id', $roleIds)
                ->where('guard_name', 'web')
                ->where('project_id', ProjectScopeResolver::GLOBAL_SCOPE_ID)
                ->pluck('id')
                ->all();

            if (count($validRoles) !== count($roleIds)) {
                throw ValidationException::withMessages([
                    'role_ids' => __('Only global roles may be assigned in global scope.'),
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $target, $roleIds): User {
            $oldRoleNames = $this->scopeService->globalRolesFor($target)->pluck('name')->values()->all();

            $this->scopeService->syncGlobalRoles($target, $roleIds);

            $newRoleNames = $this->scopeService->globalRolesFor($target)->pluck('name')->values()->all();

            $this->auditLogger->log(
                action: 'role.global_updated',
                subject: $target,
                oldValues: ['global_roles' => $oldRoleNames],
                newValues: ['global_roles' => $newRoleNames],
                actor: $actor,
            );

            return $target;
        });
    }
}

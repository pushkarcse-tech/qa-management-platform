<?php

namespace App\Actions\Projects;

use App\Enums\DefaultRole;
use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

final class UpdateProjectMemberRoles
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<int>  $projectRoleIds
     */
    public function handle(User $actor, Project $project, ProjectMember $member, array $projectRoleIds): ProjectMember
    {
        if (! $this->scopeService->authorizeGlobalBypass($actor, PermissionKey::PROJECT_MEMBER_MANAGE, (int) $project->getKey(), $project)) {
            throw new AuthorizationException('You are not authorized to manage project member roles.');
        }

        if ((int) $member->project_id !== (int) $project->getKey() || ! $member->isActive()) {
            throw ValidationException::withMessages([
                'member' => __('Only active members of this project can have their roles updated.'),
            ]);
        }

        $roleIds = array_values(array_unique(array_map('intval', $projectRoleIds)));

        if ($roleIds === []) {
            throw ValidationException::withMessages([
                'role_ids' => __('A member must have at least one project role. Remove the member instead.'),
            ]);
        }

        $validRoleIds = Role::query()
            ->whereIn('id', $roleIds)
            ->where('guard_name', 'web')
            ->whereNull('project_id')
            ->whereNotIn('name', DefaultRole::LEGACY_ROLES)
            ->pluck('id')
            ->all();

        if (count($validRoleIds) !== count($roleIds)) {
            throw ValidationException::withMessages([
                'role_ids' => __('Only active project roles (QA Manager, QA Tester) may be assigned inside a project.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $project, $member, $roleIds): ProjectMember {
            /** @var User $target */
            $target = User::query()->findOrFail($member->user_id);

            $oldRoles = $this->scopeService->projectRolesFor($target, (int) $project->getKey())->pluck('name')->values()->all();

            $this->scopeService->syncProjectRoles($target, (int) $project->getKey(), $roleIds);

            $newRoles = $this->scopeService->projectRolesFor($target, (int) $project->getKey())->pluck('name')->values()->all();

            $this->auditLogger->log(
                action: 'project.member.roles_updated',
                subject: $project,
                oldValues: ['member_user_id' => $target->getKey(), 'roles' => $oldRoles],
                newValues: ['member_user_id' => $target->getKey(), 'member_email' => $target->email, 'roles' => $newRoles],
                actor: $actor,
            );

            return $member;
        });
    }
}

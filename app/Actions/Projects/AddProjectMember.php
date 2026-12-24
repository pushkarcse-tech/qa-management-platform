<?php

namespace App\Actions\Projects;

use App\Enums\DefaultRole;
use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Chat\ProjectChatService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

final class AddProjectMember
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
        private readonly ProjectChatService $chatService,
    ) {}

    /**
     * @param  list<int>  $projectRoleIds
     */
    public function handle(User $actor, Project $project, User $target, array $projectRoleIds): ProjectMember
    {
        if (! $this->scopeService->authorizeGlobalBypass($actor, PermissionKey::PROJECT_MEMBER_MANAGE, (int) $project->getKey(), $project)) {
            throw new AuthorizationException('You are not authorized to manage project members.');
        }

        if (! $target->is_active) {
            throw ValidationException::withMessages([
                'user_id' => __('Inactive users cannot be added to a project.'),
            ]);
        }

        $roleIds = array_values(array_unique(array_map('intval', $projectRoleIds)));

        if ($roleIds === []) {
            throw ValidationException::withMessages([
                'role_ids' => __('Select at least one project role.'),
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

        return DB::transaction(function () use ($actor, $project, $target, $roleIds): ProjectMember {
            /** @var ProjectMember|null $existing */
            $existing = ProjectMember::query()
                ->where('project_id', $project->getKey())
                ->where('user_id', $target->getKey())
                ->lockForUpdate()
                ->first();

            if ($existing !== null && $existing->isActive()) {
                throw ValidationException::withMessages([
                    'user_id' => __('This user is already an active member of the project.'),
                ]);
            }

            if ($existing !== null) {
                $existing->forceFill([
                    'status' => ProjectMember::STATUS_ACTIVE,
                    'joined_at' => now(),
                    'removed_at' => null,
                    'added_by' => $actor->getKey(),
                    'removed_by' => null,
                ])->save();

                $member = $existing;
            } else {
                $member = ProjectMember::query()->create([
                    'project_id' => $project->getKey(),
                    'user_id' => $target->getKey(),
                    'status' => ProjectMember::STATUS_ACTIVE,
                    'joined_at' => now(),
                    'added_by' => $actor->getKey(),
                ]);
            }

            $this->scopeService->syncProjectRoles($target, (int) $project->getKey(), $roleIds);

            // Start a fresh chat membership period (D-14b: re-added members only see post-rejoin messages).
            $this->chatService->addMemberPeriod($project, $target, $actor);

            $roleNames = $this->scopeService->projectRolesFor($target, (int) $project->getKey())->pluck('name')->values()->all();

            $this->auditLogger->log(
                action: 'project.member.added',
                subject: $project,
                newValues: [
                    'project_id' => $project->getKey(),
                    'member_user_id' => $target->getKey(),
                    'member_email' => $target->email,
                    'roles' => $roleNames,
                ],
                actor: $actor,
            );

            return $member;
        });
    }
}

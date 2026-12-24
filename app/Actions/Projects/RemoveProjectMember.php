<?php

namespace App\Actions\Projects;

use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Chat\ProjectChatService;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RemoveProjectMember
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
        private readonly ProjectChatService $chatService,
    ) {}

    public function handle(User $actor, Project $project, ProjectMember $member): ProjectMember
    {
        if (! $this->scopeService->authorizeGlobalBypass($actor, PermissionKey::PROJECT_MEMBER_MANAGE, (int) $project->getKey(), $project)) {
            throw new AuthorizationException('You are not authorized to remove project members.');
        }

        if ((int) $member->project_id !== (int) $project->getKey()) {
            throw ValidationException::withMessages([
                'member' => __('The specified member does not belong to this project.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $project, $member): ProjectMember {
            /** @var ProjectMember $locked */
            $locked = ProjectMember::query()->whereKey($member->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isActive()) {
                return $locked;
            }

            /** @var User $target */
            $target = User::query()->findOrFail($locked->user_id);
            $oldRoles = $this->scopeService->projectRolesFor($target, (int) $project->getKey())->pluck('name')->values()->all();

            // D-26: Immediately revoke membership AND clear every role in this project scope.
            $locked->forceFill([
                'status' => ProjectMember::STATUS_REMOVED,
                'removed_at' => now(),
                'removed_by' => $actor->getKey(),
            ])->save();

            $this->scopeService->syncProjectRoles($target, (int) $project->getKey(), []);

            // D-14 / D-26: Immediately revoke all active chat membership periods and project notifications.
            $this->chatService->revokeMemberAccess($project, $target, $actor);
            app(QaNotificationService::class)->revokeForProjectMember($project, $target);

            $this->auditLogger->log(
                action: 'project.member.removed',
                subject: $project,
                oldValues: [
                    'member_user_id' => $target->getKey(),
                    'member_email' => $target->email,
                    'status' => ProjectMember::STATUS_ACTIVE,
                    'roles' => $oldRoles,
                ],
                newValues: [
                    'member_user_id' => $target->getKey(),
                    'status' => ProjectMember::STATUS_REMOVED,
                    'roles' => [],
                ],
                actor: $actor,
            );

            return $locked;
        });
    }
}

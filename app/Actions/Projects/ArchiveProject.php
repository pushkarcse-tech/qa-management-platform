<?php

namespace App\Actions\Projects;

use App\Enums\PermissionKey;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class ArchiveProject
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, Project $project): Project
    {
        if (! $this->scopeService->authorizeGlobalBypass($actor, PermissionKey::PROJECT_ARCHIVE, (int) $project->getKey(), $project)) {
            throw new AuthorizationException('You are not authorized to archive this project.');
        }

        return DB::transaction(function () use ($actor, $project): Project {
            /** @var Project $locked */
            $locked = Project::query()->whereKey($project->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isArchived()) {
                return $locked;
            }

            $oldStatus = $locked->status->value;

            $locked->forceFill([
                'status' => ProjectStatus::ARCHIVED,
                'archived_at' => now(),
                'archived_by' => $actor->getKey(),
            ])->save();

            app(QaNotificationService::class)->revokeForProject($locked);

            app(QaNotificationService::class)->revokeForProject($locked);

            $this->auditLogger->log(
                action: 'project.archived',
                subject: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => ProjectStatus::ARCHIVED->value],
                actor: $actor,
            );

            return $locked;
        });
    }
}

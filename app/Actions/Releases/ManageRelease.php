<?php

namespace App\Actions\Releases;

use App\Enums\PermissionKey;
use App\Enums\ReleaseStatus;
use App\Models\Project;
use App\Models\Release;
use App\Models\ReleaseStatusHistory;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Content\RichTextSanitizer;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ManageRelease
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
        private readonly RichTextSanitizer $sanitizer,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, Project $project, array $data): Release
    {
        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::RELEASE_CREATE)) {
            throw new AuthorizationException('You are not authorized to create releases in this project.');
        }

        $validated = Validator::make([
            'name' => trim((string) ($data['name'] ?? '')),
            'version' => trim((string) ($data['version'] ?? '')),
            'description' => $this->sanitizer->sanitize((string) ($data['description'] ?? '')),
            'planned_release_date' => ($data['planned_release_date'] ?? '') !== '' ? $data['planned_release_date'] : null,
        ], [
            'name' => ['required', 'string', 'max:200'],
            'version' => [
                'required',
                'string',
                'max:60',
                Rule::unique('releases', 'version')->where('project_id', $project->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:15000'],
            'planned_release_date' => ['nullable', 'date'],
        ])->validate();

        return DB::transaction(function () use ($actor, $project, $validated): Release {
            $release = Release::query()->create([
                'project_id' => $project->getKey(),
                'name' => $validated['name'],
                'version' => $validated['version'],
                'description' => ($validated['description'] ?? '') !== '' ? $validated['description'] : null,
                'status' => ReleaseStatus::DRAFT,
                'planned_release_date' => $validated['planned_release_date'],
                'created_by' => $actor->getKey(),
            ]);

            ReleaseStatusHistory::query()->create([
                'release_id' => $release->getKey(),
                'from_status' => null,
                'to_status' => ReleaseStatus::DRAFT->value,
                'actor_id' => $actor->getKey(),
                'comment' => 'Release created',
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'release.created',
                subject: $release,
                newValues: ['project_id' => $project->getKey(), 'version' => $release->version, 'name' => $release->name],
                actor: $actor,
            );

            return $release;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Release $release, array $data): Release
    {
        $project = $release->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::RELEASE_EDIT)) {
            throw new AuthorizationException('You are not authorized to edit this release.');
        }

        if (! $release->status->allowsEdits()) {
            throw ValidationException::withMessages([
                'status' => __('Released or cancelled releases cannot be modified.'),
            ]);
        }

        $validated = Validator::make([
            'name' => trim((string) ($data['name'] ?? '')),
            'version' => trim((string) ($data['version'] ?? '')),
            'description' => $this->sanitizer->sanitize((string) ($data['description'] ?? '')),
            'planned_release_date' => ($data['planned_release_date'] ?? '') !== '' ? $data['planned_release_date'] : null,
        ], [
            'name' => ['required', 'string', 'max:200'],
            'version' => [
                'required',
                'string',
                'max:60',
                Rule::unique('releases', 'version')->where('project_id', $project->getKey())->ignore($release->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:15000'],
            'planned_release_date' => ['nullable', 'date'],
        ])->validate();

        return DB::transaction(function () use ($actor, $release, $validated): Release {
            /** @var Release $locked */
            $locked = Release::query()->whereKey($release->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->allowsEdits()) {
                throw ValidationException::withMessages([
                    'status' => __('Released or cancelled releases cannot be modified.'),
                ]);
            }

            $old = $locked->only(['name', 'version', 'description', 'planned_release_date']);

            $locked->forceFill([
                'name' => $validated['name'],
                'version' => $validated['version'],
                'description' => ($validated['description'] ?? '') !== '' ? $validated['description'] : null,
                'planned_release_date' => $validated['planned_release_date'],
            ])->save();

            $this->auditLogger->log(
                action: 'release.updated',
                subject: $locked,
                oldValues: $old,
                newValues: $locked->only(['name', 'version', 'description', 'planned_release_date']),
                actor: $actor,
            );

            return $locked;
        });
    }

    public function transitionStatus(User $actor, Release $release, ReleaseStatus $target, ?string $comment = null): Release
    {
        $project = $release->project;
        $neededPermission = $target === ReleaseStatus::RELEASED
            ? PermissionKey::RELEASE_PUBLISH
            : PermissionKey::RELEASE_EDIT;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, $neededPermission)) {
            throw new AuthorizationException('You are not authorized to perform this release status transition.');
        }

        $cleanComment = $comment !== null ? trim($comment) : '';
        if ($target === ReleaseStatus::CANCELLED && $cleanComment === '') {
            throw ValidationException::withMessages([
                'comment' => __('A reason is mandatory when cancelling a release.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $release, $target, $cleanComment): Release {
            /** @var Release $locked */
            $locked = Release::query()->whereKey($release->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo($target)) {
                throw ValidationException::withMessages([
                    'status' => __("Cannot transition release from {$locked->status->label()} to {$target->label()}."),
                ]);
            }

            $from = $locked->status;
            $now = now();

            $updates = ['status' => $target];
            if ($target === ReleaseStatus::RELEASED) {
                $updates['published_by'] = $actor->getKey();
                $updates['released_at'] = $now;
                $updates['actual_release_date'] = $now->toDateString();
            }

            $locked->forceFill($updates)->save();

            ReleaseStatusHistory::query()->create([
                'release_id' => $locked->getKey(),
                'from_status' => $from->value,
                'to_status' => $target->value,
                'actor_id' => $actor->getKey(),
                'comment' => $cleanComment !== '' ? $cleanComment : null,
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'release.status_changed',
                subject: $locked,
                oldValues: ['status' => $from->value],
                newValues: ['status' => $target->value, 'comment' => $cleanComment ?: null],
                actor: $actor,
            );

            app(QaNotificationService::class)->notifyMembersWithPermission(
                project: $locked->project,
                permission: PermissionKey::RELEASE_VIEW,
                actor: $actor,
                event: 'release.status_changed',
                title: "Release {$locked->version} moved to {$target->label()}",
                body: $cleanComment !== '' ? $cleanComment : $locked->name,
                url: route('projects.releases.show', [$locked->project, $locked]),
                dedupePrefix: "release:{$locked->id}:status:{$target->value}:".now()->format('YmdHisv'),
            );

            return $locked;
        });
    }

    public function attachTicket(User $actor, Release $release, Ticket $ticket): void
    {
        $project = $release->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::RELEASE_EDIT)) {
            throw new AuthorizationException('You are not authorized to associate tickets with this release.');
        }

        if (! $release->status->allowsEdits()) {
            throw ValidationException::withMessages([
                'release' => __('Cannot modify tickets on a released or cancelled release.'),
            ]);
        }

        if ((int) $ticket->project_id !== (int) $project->getKey()) {
            throw ValidationException::withMessages([
                'ticket_id' => __('Only tickets belonging to the same project can be associated with this release.'),
            ]);
        }

        DB::transaction(function () use ($actor, $release, $ticket): void {
            $exists = DB::table('release_tickets')
                ->where('release_id', $release->getKey())
                ->where('ticket_id', $ticket->getKey())
                ->exists();

            if ($exists) {
                return;
            }

            DB::table('release_tickets')->insert([
                'release_id' => $release->getKey(),
                'ticket_id' => $ticket->getKey(),
                'added_by' => $actor->getKey(),
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'release.ticket_attached',
                subject: $release,
                newValues: ['release_id' => $release->getKey(), 'ticket_id' => $ticket->getKey(), 'ticket_code' => $ticket->code],
                actor: $actor,
            );
        });
    }

    public function detachTicket(User $actor, Release $release, Ticket $ticket): void
    {
        $project = $release->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::RELEASE_EDIT)) {
            throw new AuthorizationException('You are not authorized to detach tickets from this release.');
        }

        if (! $release->status->allowsEdits()) {
            throw ValidationException::withMessages([
                'release' => __('Cannot modify tickets on a released or cancelled release.'),
            ]);
        }

        DB::transaction(function () use ($actor, $release, $ticket): void {
            $deleted = DB::table('release_tickets')
                ->where('release_id', $release->getKey())
                ->where('ticket_id', $ticket->getKey())
                ->delete();

            if ($deleted > 0) {
                $this->auditLogger->log(
                    action: 'release.ticket_detached',
                    subject: $release,
                    oldValues: ['release_id' => $release->getKey(), 'ticket_id' => $ticket->getKey(), 'ticket_code' => $ticket->code],
                    actor: $actor,
                );
            }
        });
    }
}

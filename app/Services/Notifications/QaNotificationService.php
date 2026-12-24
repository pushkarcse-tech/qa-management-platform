<?php

namespace App\Services\Notifications;

use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lightweight, database-backed, project-scoped in-app notification service.
 *
 * Guarantees:
 * - Dispatched strictly after DB transaction commit (`DB::afterCommit`).
 * - Never notifies inactive users, non-members, or the acting user about their own action.
 * - Idempotent via unique `(notifiable_type, notifiable_id, dedupe_key)` constraint.
 * - Zero paid services, WebSockets, or Reverb required.
 */
final class QaNotificationService
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    public function notifyUser(
        Project $project,
        ?User $recipient,
        ?User $actor,
        string $event,
        string $title,
        string $body,
        string $url,
        string $dedupeKey,
        PermissionKey|string|null $requiredPermission = null,
    ): void {
        if ($recipient === null || ! $recipient->is_active) {
            return;
        }

        if ($actor !== null && (int) $recipient->getKey() === (int) $actor->getKey()) {
            return;
        }

        DB::afterCommit(function () use ($project, $recipient, $actor, $event, $title, $body, $url, $dedupeKey, $requiredPermission): void {
            $freshRecipient = User::query()->find($recipient->getKey());
            if ($freshRecipient === null || ! $freshRecipient->is_active) {
                return;
            }

            if (! $project->hasActiveMember($freshRecipient)) {
                return;
            }

            if ($requiredPermission !== null && ! $this->scopeService->hasActiveProjectPermission($freshRecipient, $project, $requiredPermission)) {
                return;
            }

            $this->insertOnce($freshRecipient, [
                'event' => $event,
                'title' => mb_substr(trim($title), 0, 160),
                'body' => mb_substr(trim($body), 0, 320),
                'project_id' => (int) $project->getKey(),
                'project_code' => (string) $project->code,
                'url' => $url,
                'actor_name' => $actor?->name,
            ], $dedupeKey);
        });
    }

    public function notifyMembersWithPermission(
        Project $project,
        PermissionKey|string $permission,
        ?User $actor,
        string $event,
        string $title,
        string $body,
        string $url,
        string $dedupePrefix,
    ): void {
        DB::afterCommit(function () use ($project, $permission, $actor, $event, $title, $body, $url, $dedupePrefix): void {
            /** @var Collection<int, User> $members */
            $members = $project->members()
                ->with('user')
                ->where('status', ProjectMember::STATUS_ACTIVE)
                ->get()
                ->pluck('user')
                ->filter(fn (?User $u): bool => $u !== null && $u->is_active);

            foreach ($members as $member) {
                if ($actor !== null && (int) $member->getKey() === (int) $actor->getKey()) {
                    continue;
                }

                if (! $this->scopeService->hasActiveProjectPermission($member, $project, $permission)) {
                    continue;
                }

                $this->insertOnce($member, [
                    'event' => $event,
                    'title' => mb_substr(trim($title), 0, 160),
                    'body' => mb_substr(trim($body), 0, 320),
                    'project_id' => (int) $project->getKey(),
                    'project_code' => (string) $project->code,
                    'url' => $url,
                    'actor_name' => $actor?->name,
                ], "{$dedupePrefix}:u{$member->getKey()}");
            }
        });
    }

    public function unreadCountFor(User $user): int
    {
        return DB::table('notifications')
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->whereNull('read_at')
            ->count();
    }

    public function markRead(User $user, string $notificationId): bool
    {
        return DB::table('notifications')
            ->where('id', $notificationId)
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]) > 0;
    }

    public function markAllRead(User $user): int
    {
        return DB::table('notifications')
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);
    }

    /**
     * Immediately remove in-app notifications tied to a project when a member is removed (D-26).
     */
    public function revokeForProjectMember(Project $project, User $user): void
    {
        DB::table('notifications')
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->where('data->project_id', (int) $project->getKey())
            ->delete();
    }

    /**
     * Clear active in-app notifications when a project is archived.
     */
    public function revokeForProject(Project $project): void
    {
        DB::table('notifications')
            ->where('data->project_id', (int) $project->getKey())
            ->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function insertOnce(User $recipient, array $data, string $dedupeKey): void
    {
        $now = now();

        try {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'qa.workflow',
                'notifiable_type' => $recipient->getMorphClass(),
                'notifiable_id' => $recipient->getKey(),
                'data' => json_encode($data, JSON_THROW_ON_ERROR),
                'dedupe_key' => mb_substr($dedupeKey, 0, 160),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Intentional idempotent skip on retries or duplicate triggers.
        }
    }
}

<?php

namespace App\Services\Chat;

use App\Enums\PermissionKey;
use App\Models\ChatGroup;
use App\Models\ChatGroupMember;
use App\Models\ChatGroupRead;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Single authoritative service for project group chat security (D-14, D-14b, D-26).
 *
 * Every read, poll, send, unread-count, and cursor update requires:
 * 1. Active user account
 * 2. Active `project_members` row
 * 3. Active `chat_group_members` membership period (`removed_at IS NULL`)
 * 4. Scoped project permission (`group.view` / `group.message`)
 *
 * Message visibility is ALWAYS bounded by BOTH `history_access_from` AND
 * `history_after_message_id` (prevents same-second leakage on MySQL 8 TIMESTAMP).
 */
final class ProjectChatService
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function ensureGroupForProject(Project $project, ?User $actor = null): ChatGroup
    {
        return ChatGroup::query()->firstOrCreate(
            ['project_id' => $project->getKey()],
            [
                'name' => "{$project->name} ({$project->code})",
                'created_by' => $actor?->getKey(),
            ],
        );
    }

    /**
     * Start a brand-new append-only chat membership period (never reuses removed periods).
     */
    public function addMemberPeriod(Project $project, User $user, ?User $actor = null): ChatGroupMember
    {
        return DB::transaction(function () use ($project, $user, $actor): ChatGroupMember {
            $group = $this->ensureGroupForProject($project, $actor);

            $existingActive = ChatGroupMember::query()
                ->where('group_id', $group->getKey())
                ->where('user_id', $user->getKey())
                ->whereNull('removed_at')
                ->lockForUpdate()
                ->first();

            if ($existingActive !== null) {
                return $existingActive;
            }

            $maxMessageId = (int) (ChatMessage::query()
                ->where('group_id', $group->getKey())
                ->lockForUpdate()
                ->max('id') ?? 0);

            $now = now();

            return ChatGroupMember::query()->create([
                'group_id' => $group->getKey(),
                'user_id' => $user->getKey(),
                'group_role' => 'member',
                'joined_at' => $now,
                'history_access_from' => $now,
                'history_after_message_id' => $maxMessageId,
                'removed_at' => null,
                'added_by' => $actor?->getKey(),
                'created_at' => $now,
            ]);
        });
    }

    /**
     * Immediately close all active chat membership periods for a user in a project (D-14, D-26).
     */
    public function revokeMemberAccess(Project $project, User $user, ?User $actor = null): void
    {
        $group = ChatGroup::query()->where('project_id', $project->getKey())->first();
        if ($group === null) {
            return;
        }

        ChatGroupMember::query()
            ->where('group_id', $group->getKey())
            ->where('user_id', $user->getKey())
            ->whereNull('removed_at')
            ->update([
                'removed_at' => now(),
                'removed_by' => $actor?->getKey(),
            ]);
    }

    public function activeMembership(User $user, Project $project): ?ChatGroupMember
    {
        if (! $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::GROUP_VIEW)) {
            return null;
        }

        $group = ChatGroup::query()->where('project_id', $project->getKey())->first();
        if ($group === null) {
            return null;
        }

        return ChatGroupMember::query()
            ->where('group_id', $group->getKey())
            ->where('user_id', $user->getKey())
            ->whereNull('removed_at')
            ->latest('id')
            ->first();
    }

    /**
     * @return Collection<int, ChatMessage>
     */
    public function messagesFor(User $user, Project $project, int $afterMessageId = 0, int $limit = 100): Collection
    {
        $membership = $this->activeMembership($user, $project);
        if ($membership === null) {
            throw new AuthorizationException('You do not have access to this project chat.');
        }

        $minId = max($afterMessageId, (int) $membership->history_after_message_id);

        return ChatMessage::query()
            ->with(['sender', 'ticket.project'])
            ->where('group_id', $membership->group_id)
            ->where('id', '>', $minId)
            ->where('created_at', '>=', $membership->history_access_from)
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function sendMessage(User $user, Project $project, string $body, ?int $ticketId = null): ChatMessage
    {
        $membership = $this->activeMembership($user, $project);
        if ($membership === null
            || $project->isArchived()
            || ! $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::GROUP_MESSAGE)) {
            throw new AuthorizationException('You are not authorized to send messages in this project chat.');
        }

        $validated = Validator::make([
            'body' => trim($body),
            'ticket_id' => $ticketId,
        ], [
            'body' => ['required', 'string', 'max:2000'],
            'ticket_id' => ['nullable', 'integer'],
        ])->validate();

        $referencedTicketId = null;
        if ($validated['ticket_id'] !== null) {
            $ticket = Ticket::query()->whereKey($validated['ticket_id'])->first();
            if ($ticket === null || (int) $ticket->project_id !== (int) $project->getKey()) {
                throw ValidationException::withMessages([
                    'ticket_id' => __('Referenced ticket must belong to this project.'),
                ]);
            }
            $referencedTicketId = (int) $ticket->getKey();
        }

        return DB::transaction(function () use ($user, $project, $membership, $validated, $referencedTicketId): ChatMessage {
            $message = ChatMessage::query()->create([
                'group_id' => $membership->group_id,
                'sender_id' => $user->getKey(),
                'body' => $validated['body'],
                'ticket_id' => $referencedTicketId,
                'created_at' => now(),
            ]);

            $this->markReadUpTo($user, $project, (int) $message->getKey());

            $this->auditLogger->log(
                action: 'chat.message_sent',
                subject: $message,
                newValues: ['project_id' => $project->getKey(), 'group_id' => $membership->group_id, 'ticket_id' => $referencedTicketId],
                actor: $user,
            );

            app(QaNotificationService::class)->notifyMembersWithPermission(
                project: $project,
                permission: PermissionKey::GROUP_VIEW,
                actor: $user,
                event: 'chat.message_sent',
                title: "New message in {$project->code} chat",
                body: "{$user->name} posted in {$project->code} group chat. Open chat to view.",
                url: route('projects.chat', $project),
                dedupePrefix: "chat:{$project->id}:msg:{$message->id}",
            );

            return $message;
        });
    }

    public function markReadUpTo(User $user, Project $project, int $messageId): void
    {
        $membership = $this->activeMembership($user, $project);
        if ($membership === null) {
            return;
        }

        // Only advance cursor to messages strictly within this membership period.
        $exists = ChatMessage::query()
            ->where('group_id', $membership->group_id)
            ->whereKey($messageId)
            ->where('id', '>', $membership->history_after_message_id)
            ->where('created_at', '>=', $membership->history_access_from)
            ->exists();

        if (! $exists) {
            return;
        }

        $cursor = ChatGroupRead::query()->firstOrNew([
            'membership_id' => $membership->getKey(),
        ]);

        if ((int) ($cursor->last_read_message_id ?? 0) < $messageId) {
            $cursor->fill([
                'group_id' => $membership->group_id,
                'user_id' => $user->getKey(),
                'last_read_message_id' => $messageId,
                'updated_at' => now(),
            ])->save();
        }
    }

    public function unreadCountFor(User $user, Project $project): int
    {
        $membership = $this->activeMembership($user, $project);
        if ($membership === null) {
            return 0;
        }

        $cursor = ChatGroupRead::query()
            ->where('membership_id', $membership->getKey())
            ->first();

        $afterId = max((int) ($cursor?->last_read_message_id ?? 0), (int) $membership->history_after_message_id);

        return ChatMessage::query()
            ->where('group_id', $membership->group_id)
            ->where('id', '>', $afterId)
            ->where('created_at', '>=', $membership->history_access_from)
            ->where('sender_id', '!=', $user->getKey())
            ->count();
    }
}

<?php

namespace App\Actions\Tickets;

use App\Enums\PermissionKey;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Assign, reassign, or unassign a ticket's responsible QA Tester.
 *
 * - Strictly validates that any assignee is an active member of the same project
 *   holding `test_execution.create` (never Super Admin, inactive, or cross-project).
 * - Preserves full append-only history in `ticket_assignments` & `ticket_status_history`.
 * - NEVER modifies test-case-level assignments (independent assignment levels).
 * - NEVER unlocks D-07 locked core ticket fields.
 */
final class ReassignTicket
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, Ticket $ticket, ?User $assignee, ?string $reason = null): Ticket
    {
        $project = $ticket->project;

        if ($project->isArchived() || $ticket->status->isTerminal() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TICKET_ASSIGN)) {
            throw new AuthorizationException('You are not authorized to assign this ticket.');
        }

        if ($assignee !== null) {
            if (! $project->hasActiveMember($assignee)
                || ! $this->scopeService->hasActiveProjectPermission($assignee, $project, PermissionKey::TEST_EXECUTION_CREATE)) {
                throw ValidationException::withMessages([
                    'assignee_id' => __('Only active QA Testers in this project can be assigned to a ticket.'),
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $ticket, $assignee, $reason): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            $fromId = $locked->current_assignee_id;
            $toId = $assignee?->getKey();

            if ($fromId === $toId) {
                return $locked;
            }

            $now = now();
            $cleanReason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

            TicketAssignment::query()
                ->where('ticket_id', $locked->getKey())
                ->whereNull('ended_at')
                ->update(['ended_at' => $now]);

            if ($assignee !== null) {
                TicketAssignment::query()->create([
                    'ticket_id' => $locked->getKey(),
                    'from_user_id' => $fromId,
                    'to_user_id' => $toId,
                    'assigned_by' => $actor->getKey(),
                    'reason' => $cleanReason,
                    'assigned_at' => $now,
                ]);
            }

            $locked->forceFill([
                'current_assignee_id' => $toId,
            ])->save();

            $comment = $assignee !== null
                ? "QA Tester assigned to {$assignee->name}".($cleanReason ? " — {$cleanReason}" : '')
                : 'QA Tester unassigned'.($cleanReason ? " — {$cleanReason}" : '');

            TicketStatusHistory::query()->create([
                'ticket_id' => $locked->getKey(),
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'actor_id' => $actor->getKey(),
                'comment' => $comment,
                'metadata' => ['from_user_id' => $fromId, 'to_user_id' => $toId],
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: $assignee !== null ? 'ticket.reassigned' : 'ticket.unassigned',
                subject: $locked,
                oldValues: ['current_assignee_id' => $fromId],
                newValues: ['current_assignee_id' => $toId, 'reason' => $cleanReason],
                actor: $actor,
            );

            if ($assignee !== null) {
                app(QaNotificationService::class)->notifyUser(
                    project: $locked->project,
                    recipient: $assignee,
                    actor: $actor,
                    event: 'ticket.assigned',
                    title: "Assigned to {$locked->code}",
                    body: $cleanReason ?? "You are now the assigned QA Tester for {$locked->title}.",
                    url: route('projects.tickets.show', [$locked->project, $locked]),
                    dedupeKey: "ticket:{$locked->id}:assigned:{$assignee->id}:".now()->format('YmdHisv'),
                );
            }

            return $locked;
        });
    }
}

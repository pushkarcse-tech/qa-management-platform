<?php

namespace App\Actions\Tickets;

use App\Enums\PermissionKey;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReassignTicket
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, Ticket $ticket, User $assignee, ?string $reason = null): Ticket
    {
        $project = $ticket->project;

        if ($project->isArchived() || $ticket->status->isTerminal() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TICKET_ASSIGN)) {
            throw new AuthorizationException('You are not authorized to assign this ticket.');
        }

        if (! $project->hasActiveMember($assignee)) {
            throw ValidationException::withMessages([
                'assignee_id' => __('The selected developer must be an active member of this project.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $ticket, $assignee, $reason): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            $fromId = $locked->current_assignee_id;
            $now = now();

            TicketAssignment::query()
                ->where('ticket_id', $locked->getKey())
                ->whereNull('ended_at')
                ->update(['ended_at' => $now]);

            TicketAssignment::query()->create([
                'ticket_id' => $locked->getKey(),
                'from_user_id' => $fromId,
                'to_user_id' => $assignee->getKey(),
                'assigned_by' => $actor->getKey(),
                'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
                'assigned_at' => $now,
            ]);

            $locked->forceFill([
                'current_assignee_id' => $assignee->getKey(),
            ])->save();

            TicketStatusHistory::query()->create([
                'ticket_id' => $locked->getKey(),
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'actor_id' => $actor->getKey(),
                'comment' => "Primary owner assigned to {$assignee->name}".($reason ? ' — '.trim($reason) : ''),
                'metadata' => ['from_user_id' => $fromId, 'to_user_id' => $assignee->getKey()],
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'ticket.reassigned',
                subject: $locked,
                oldValues: ['current_assignee_id' => $fromId],
                newValues: ['current_assignee_id' => $assignee->getKey(), 'reason' => $reason],
                actor: $actor,
            );

            return $locked;
        });
    }
}

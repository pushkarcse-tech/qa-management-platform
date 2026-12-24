<?php

namespace App\Actions\Tickets;

use App\Enums\PermissionKey;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Tickets\TicketStateMachine;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PickTicket
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly TicketStateMachine $stateMachine,
    ) {}

    public function handle(User $actor, Ticket $ticket): Ticket
    {
        if ($ticket->project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $ticket->project, PermissionKey::TICKET_PICK)) {
            throw new AuthorizationException('You are not authorized to pick this ticket.');
        }

        return DB::transaction(function () use ($actor, $ticket): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== TicketStatus::OPEN || $locked->current_assignee_id !== null) {
                throw ValidationException::withMessages([
                    'status' => __('This ticket has already been picked or is not open.'),
                ]);
            }

            $now = now();

            $updated = $this->stateMachine->transition(
                ticket: $locked,
                target: TicketStatus::PICKED,
                actor: $actor,
                comment: 'Picked by developer',
                attributes: [
                    'current_assignee_id' => $actor->getKey(),
                    'picked_at' => $now,
                ],
            );

            TicketAssignment::query()->create([
                'ticket_id' => $updated->getKey(),
                'from_user_id' => null,
                'to_user_id' => $actor->getKey(),
                'assigned_by' => $actor->getKey(),
                'reason' => 'Self-assigned (picked)',
                'assigned_at' => $now,
            ]);

            return $updated;
        });
    }
}

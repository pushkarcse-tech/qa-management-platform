<?php

namespace App\Actions\Tickets;

use App\Enums\PermissionKey;
use App\Enums\TestCaseStatus;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Tickets\TicketStateMachine;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * QA Manager ticket completion action.
 *
 * Enforces that a ticket CANNOT be closed merely because test cases exist:
 * it must have at least one test case AND every test case must be ACCEPTED
 * after independent review.
 */
final class CompleteTicketTesting
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly TicketStateMachine $stateMachine,
    ) {}

    public function handle(User $actor, Ticket $ticket, ?string $comment = null): Ticket
    {
        $project = $ticket->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TICKET_CLOSE)) {
            throw new AuthorizationException('You are not authorized to close this ticket.');
        }

        return DB::transaction(function () use ($actor, $ticket, $comment): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status->isTerminal()) {
                throw ValidationException::withMessages([
                    'status' => __('This ticket is already closed.'),
                ]);
            }

            $cases = $locked->testCases()->lockForUpdate()->get();

            if ($cases->isEmpty()) {
                throw ValidationException::withMessages([
                    'test_cases' => __('At least one accepted test case is required before closing this ticket.'),
                ]);
            }

            $unacceptedCount = $cases->filter(
                static fn ($case): bool => $case->status !== TestCaseStatus::ACCEPTED
            )->count();

            if ($unacceptedCount > 0) {
                throw ValidationException::withMessages([
                    'test_cases' => __("All test cases must be executed, passed, and accepted before closing ({$unacceptedCount} remaining)."),
                ]);
            }

            return $this->stateMachine->transition(
                ticket: $locked,
                target: TicketStatus::CLOSED,
                actor: $actor,
                comment: ($comment !== null && trim($comment) !== '') ? trim($comment) : 'All test cases accepted; ticket closed by QA Manager',
                attributes: ['closed_at' => now()],
                metadata: ['accepted_test_cases' => $cases->count()],
            );
        });
    }
}

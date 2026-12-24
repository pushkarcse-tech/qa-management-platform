<?php

namespace App\Actions\Tickets;

use App\Enums\PermissionKey;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketReverification;
use App\Models\TicketStatusHistory;
use App\Models\TicketValidation;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Tickets\TicketStateMachine;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TicketWorkflowActions
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly TicketStateMachine $stateMachine,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function markValid(User $actor, Ticket $ticket, ?string $comment = null): Ticket
    {
        $this->requirePermission($actor, $ticket, PermissionKey::TICKET_MARK_VALID);

        return DB::transaction(function () use ($actor, $ticket, $comment): Ticket {
            $updated = $this->stateMachine->transition($ticket, TicketStatus::IN_PROGRESS, $actor, $comment ?: 'Marked valid');

            TicketValidation::query()->create([
                'ticket_id' => $updated->getKey(),
                'developer_id' => $actor->getKey(),
                'result' => 'valid',
                'reason' => $comment !== null && trim($comment) !== '' ? trim($comment) : null,
                'decided_at' => now(),
            ]);

            return $updated;
        });
    }

    public function markInvalid(User $actor, Ticket $ticket, string $reason): Ticket
    {
        $this->requirePermission($actor, $ticket, PermissionKey::TICKET_MARK_INVALID);
        $cleanReason = $this->requireReason($reason, 'reason', 'A reason is required to mark a ticket invalid.');

        return DB::transaction(function () use ($actor, $ticket, $cleanReason): Ticket {
            $updated = $this->stateMachine->transition($ticket, TicketStatus::INVALID_PENDING_QA_DECISION, $actor, $cleanReason);

            TicketValidation::query()->create([
                'ticket_id' => $updated->getKey(),
                'developer_id' => $actor->getKey(),
                'result' => 'invalid',
                'reason' => $cleanReason,
                'decided_at' => now(),
            ]);

            return $updated;
        });
    }

    public function acceptInvalid(User $actor, Ticket $ticket, ?string $comment = null): Ticket
    {
        $this->requirePermission($actor, $ticket, PermissionKey::TICKET_CLOSE);

        return $this->stateMachine->transition(
            ticket: $ticket,
            target: TicketStatus::CLOSED_INVALID,
            actor: $actor,
            comment: $comment ?: 'Accepted as invalid',
            attributes: ['closed_at' => now()],
        );
    }

    public function sendBackInvalid(User $actor, Ticket $ticket, string $reason): Ticket
    {
        $this->requirePermission($actor, $ticket, PermissionKey::TICKET_REOPEN);
        $cleanReason = $this->requireReason($reason, 'reason', 'A reason is required to send the ticket back to the developer.');

        return $this->stateMachine->transition($ticket, TicketStatus::PICKED, $actor, $cleanReason);
    }

    public function resolve(User $actor, Ticket $ticket, string $resolutionNote, ?string $fixBuildVersion = null): Ticket
    {
        $this->requirePermission($actor, $ticket, PermissionKey::TICKET_RESOLVE);
        $cleanNote = $this->requireReason($resolutionNote, 'resolution_note', 'A resolution note is required.');

        return DB::transaction(function () use ($actor, $ticket, $cleanNote, $fixBuildVersion): Ticket {
            $updated = $this->stateMachine->transition(
                ticket: $ticket,
                target: TicketStatus::RESOLVED,
                actor: $actor,
                comment: $cleanNote,
                attributes: [
                    'resolution_note' => $cleanNote,
                    'fix_build_version' => $fixBuildVersion !== null && trim($fixBuildVersion) !== '' ? trim($fixBuildVersion) : null,
                    'resolved_at' => now(),
                    'current_reverifier_id' => $ticket->current_reverifier_id ?? $ticket->raised_by,
                ],
            );

            $testerId = $updated->current_reverifier_id ?? $updated->raised_by;
            TicketReverification::query()->create([
                'ticket_id' => $updated->getKey(),
                'original_tester_id' => $updated->raised_by,
                'assigned_tester_id' => $testerId,
                'created_at' => now(),
            ]);

            return $updated;
        });
    }

    public function resumeReopened(User $actor, Ticket $ticket, ?string $comment = null): Ticket
    {
        $this->requirePermission($actor, $ticket, PermissionKey::TICKET_MARK_VALID);

        return $this->stateMachine->transition($ticket, TicketStatus::IN_PROGRESS, $actor, $comment ?: 'Resumed work on reopened ticket');
    }

    public function submitReverification(User $actor, Ticket $ticket, bool $passed, ?string $comment = null): Ticket
    {
        $this->requirePermission($actor, $ticket, PermissionKey::TICKET_REVERIFY);

        $assignedTesterId = $ticket->current_reverifier_id ?? $ticket->raised_by;
        if ((int) $assignedTesterId !== (int) $actor->getKey()) {
            throw new AuthorizationException('Only the assigned QA reverifier can submit reverification.');
        }

        if (! $passed) {
            $cleanComment = $this->requireReason((string) $comment, 'comment', 'A comment is required when reverification fails.');
        } else {
            $cleanComment = $comment !== null && trim($comment) !== '' ? trim($comment) : 'Reverification passed';
        }

        return DB::transaction(function () use ($actor, $ticket, $passed, $cleanComment): Ticket {
            $current = $ticket->fresh();

            if ($current->status === TicketStatus::RESOLVED) {
                $current = $this->stateMachine->transition($current, TicketStatus::REVERIFICATION, $actor, 'Reverification started');
            }

            $target = $passed ? TicketStatus::CLOSED : TicketStatus::REOPENED;
            $attributes = $passed
                ? ['closed_at' => now()]
                : ['reopen_count' => $current->reopen_count + 1, 'closed_at' => null];

            $updated = $this->stateMachine->transition($current, $target, $actor, $cleanComment, $attributes);

            $reverification = TicketReverification::query()
                ->where('ticket_id', $updated->getKey())
                ->whereNull('decided_at')
                ->latest('id')
                ->first();

            if ($reverification !== null) {
                $reverification->forceFill([
                    'result' => $passed ? 'pass' : 'fail',
                    'comment' => $cleanComment,
                    'decided_by' => $actor->getKey(),
                    'decided_at' => now(),
                ])->save();
            } else {
                TicketReverification::query()->create([
                    'ticket_id' => $updated->getKey(),
                    'original_tester_id' => $updated->raised_by,
                    'assigned_tester_id' => $actor->getKey(),
                    'result' => $passed ? 'pass' : 'fail',
                    'comment' => $cleanComment,
                    'decided_by' => $actor->getKey(),
                    'decided_at' => now(),
                    'created_at' => now(),
                ]);
            }

            return $updated;
        });
    }

    /**
     * D-10: QA Manager may reassign reverification to another active QA member in the same project
     * with mandatory reason and audit history.
     */
    public function reassignReverification(User $actor, Ticket $ticket, User $newTester, string $reason): Ticket
    {
        $this->requirePermission($actor, $ticket, PermissionKey::TICKET_REASSIGN_REVERIFICATION);
        $cleanReason = $this->requireReason($reason, 'reason', 'A mandatory reason is required to reassign reverification (D-10).');

        if (! in_array($ticket->status, [TicketStatus::RESOLVED, TicketStatus::REVERIFICATION], true)) {
            throw ValidationException::withMessages([
                'status' => __('Reverification can only be reassigned when the ticket is resolved or awaiting reverification.'),
            ]);
        }

        if (! $ticket->project->hasActiveMember($newTester)) {
            throw ValidationException::withMessages([
                'new_tester_id' => __('The selected tester must be an active member of the same project.'),
            ]);
        }

        if (! $this->scopeService->hasActiveProjectPermission($newTester, $ticket->project, PermissionKey::TICKET_REVERIFY)) {
            throw ValidationException::withMessages([
                'new_tester_id' => __('The selected user does not have reverification permission in this project.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $ticket, $newTester, $cleanReason): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            $previousTesterId = $locked->current_reverifier_id ?? $locked->raised_by;

            $locked->forceFill([
                'current_reverifier_id' => $newTester->getKey(),
            ])->save();

            TicketReverification::query()->create([
                'ticket_id' => $locked->getKey(),
                'original_tester_id' => $locked->raised_by,
                'assigned_tester_id' => $newTester->getKey(),
                'reassigned_by' => $actor->getKey(),
                'reassignment_reason' => $cleanReason,
                'created_at' => now(),
            ]);

            TicketStatusHistory::query()->create([
                'ticket_id' => $locked->getKey(),
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'actor_id' => $actor->getKey(),
                'comment' => "Reverification reassigned to {$newTester->name}: {$cleanReason}",
                'metadata' => [
                    'previous_tester_id' => $previousTesterId,
                    'new_tester_id' => $newTester->getKey(),
                ],
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'ticket.reverification_reassigned',
                subject: $locked,
                oldValues: ['current_reverifier_id' => $previousTesterId],
                newValues: ['current_reverifier_id' => $newTester->getKey(), 'reason' => $cleanReason],
                actor: $actor,
            );

            return $locked;
        });
    }

    /**
     * D-08b: Reopening `closed` or `closed_invalid` requires `ticket.reopen_closed` + mandatory reason.
     */
    public function reopenClosed(User $actor, Ticket $ticket, string $reason): Ticket
    {
        $this->requirePermission($actor, $ticket, PermissionKey::TICKET_REOPEN_CLOSED);
        $cleanReason = $this->requireReason($reason, 'reason', 'A mandatory reason is required to reopen a closed ticket.');

        if (! $ticket->status->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => __('Only closed or closed-invalid tickets can be reopened with this action.'),
            ]);
        }

        return $this->stateMachine->transition(
            ticket: $ticket,
            target: TicketStatus::REOPENED,
            actor: $actor,
            comment: $cleanReason,
            attributes: [
                'closed_at' => null,
                'reopen_count' => $ticket->reopen_count + 1,
            ],
            metadata: ['reopened_from_terminal' => $ticket->status->value],
        );
    }

    private function requirePermission(User $actor, Ticket $ticket, PermissionKey $permission): void
    {
        if ($ticket->project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $ticket->project, $permission)) {
            throw new AuthorizationException("You are not authorized to perform [{$permission->value}] on this ticket.");
        }
    }

    private function requireReason(string $value, string $field, string $message): string
    {
        $clean = trim($value);
        if ($clean === '') {
            throw ValidationException::withMessages([$field => __($message)]);
        }

        return $clean;
    }
}

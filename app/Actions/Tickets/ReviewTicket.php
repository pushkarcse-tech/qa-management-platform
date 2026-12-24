<?php

namespace App\Actions\Tickets;

use App\Enums\PermissionKey;
use App\Enums\TicketReviewStatus;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReviewTicket
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, Ticket $ticket, string $decision, ?string $comment = null): Ticket
    {
        $project = $ticket->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TICKET_APPROVE)) {
            throw new AuthorizationException('You are not authorized to review tickets in this project.');
        }

        // Strict self-approval protection: creators (including QA Managers) cannot approve/review their own ticket.
        if ((int) $ticket->raised_by === (int) $actor->getKey()) {
            throw new AuthorizationException('You cannot review or approve a ticket that you created.');
        }

        $decision = strtolower(trim($decision));
        if (! in_array($decision, [TicketApproval::DECISION_APPROVED, TicketApproval::DECISION_REJECTED, TicketApproval::DECISION_SENT_BACK], true)) {
            throw ValidationException::withMessages([
                'decision' => __('Decision must be approved, rejected, or sent_back.'),
            ]);
        }

        $cleanComment = $comment !== null ? trim($comment) : '';

        if (in_array($decision, [TicketApproval::DECISION_REJECTED, TicketApproval::DECISION_SENT_BACK], true) && $cleanComment === '') {
            throw ValidationException::withMessages([
                'comment' => __('A comment is mandatory when rejecting or sending back a ticket for clarification.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $ticket, $decision, $cleanComment): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->review_status !== TicketReviewStatus::PENDING_REVIEW) {
                throw ValidationException::withMessages([
                    'review_status' => __('Only tickets pending review can be reviewed.'),
                ]);
            }

            if ((int) $locked->raised_by === (int) $actor->getKey()) {
                throw new AuthorizationException('You cannot review or approve a ticket that you created.');
            }

            $oldReviewStatus = $locked->review_status->value;
            $newReviewStatus = match ($decision) {
                TicketApproval::DECISION_APPROVED => TicketReviewStatus::APPROVED,
                TicketApproval::DECISION_REJECTED => TicketReviewStatus::REJECTED,
                TicketApproval::DECISION_SENT_BACK => TicketReviewStatus::NEEDS_CLARIFICATION,
            };

            $now = now();

            $locked->forceFill([
                'review_status' => $newReviewStatus,
            ])->save();

            TicketApproval::query()->create([
                'project_id' => $locked->project_id,
                'ticket_id' => $locked->getKey(),
                'decision_type' => TicketApproval::TYPE_TICKET_REVIEW,
                'decision' => $decision,
                'actor_id' => $actor->getKey(),
                'comment' => $cleanComment !== '' ? $cleanComment : null,
                'decided_at' => $now,
                'created_at' => $now,
            ]);

            TicketStatusHistory::query()->create([
                'ticket_id' => $locked->getKey(),
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'actor_id' => $actor->getKey(),
                'comment' => "Ticket review: {$newReviewStatus->label()}".($cleanComment !== '' ? " — {$cleanComment}" : ''),
                'metadata' => ['decision_type' => TicketApproval::TYPE_TICKET_REVIEW, 'decision' => $decision],
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'ticket.reviewed',
                subject: $locked,
                oldValues: ['review_status' => $oldReviewStatus],
                newValues: [
                    'code' => $locked->code,
                    'project_id' => $locked->project_id,
                    'review_status' => $newReviewStatus->value,
                    'decision' => $decision,
                    'comment' => $cleanComment !== '' ? $cleanComment : null,
                ],
                actor: $actor,
            );

            $notifier = app(QaNotificationService::class);
            $url = route('projects.tickets.show', [$locked->project, $locked]);
            $recipient = User::query()->find($locked->raised_by);
            $notifier->notifyUser(
                project: $locked->project,
                recipient: $recipient,
                actor: $actor,
                event: "ticket.review_{$decision}",
                title: "{$locked->code} — {$newReviewStatus->label()}",
                body: $cleanComment !== '' ? $cleanComment : "{$actor->name} marked {$locked->code} as {$newReviewStatus->label()}.",
                url: $url,
                dedupeKey: "ticket:{$locked->id}:review:{$decision}:".now()->format('YmdHisv'),
            );

            return $locked;
        });
    }
}

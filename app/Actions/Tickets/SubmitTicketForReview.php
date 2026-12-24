<?php

namespace App\Actions\Tickets;

use App\Enums\PermissionKey;
use App\Enums\TicketReviewStatus;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SubmitTicketForReview
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, Ticket $ticket, ?string $comment = null): Ticket
    {
        $project = $ticket->project;

        if ($project->isArchived()
            || ! $project->hasActiveMember($actor)
            || ((int) $ticket->raised_by !== (int) $actor->getKey()
                && ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TICKET_UPDATE))) {
            throw new AuthorizationException('You are not authorized to resubmit this ticket for review.');
        }

        return DB::transaction(function () use ($actor, $ticket, $comment): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->review_status !== TicketReviewStatus::NEEDS_CLARIFICATION) {
                throw ValidationException::withMessages([
                    'review_status' => __('Only tickets needing clarification can be resubmitted for review.'),
                ]);
            }

            $now = now();
            $cleanComment = $comment !== null && trim($comment) !== '' ? trim($comment) : 'Resubmitted for QA Manager review';

            $locked->forceFill([
                'review_status' => TicketReviewStatus::PENDING_REVIEW,
            ])->save();

            TicketStatusHistory::query()->create([
                'ticket_id' => $locked->getKey(),
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'actor_id' => $actor->getKey(),
                'comment' => $cleanComment,
                'metadata' => ['review_status' => TicketReviewStatus::PENDING_REVIEW->value],
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'ticket.resubmitted_for_review',
                subject: $locked,
                oldValues: ['review_status' => TicketReviewStatus::NEEDS_CLARIFICATION->value],
                newValues: ['review_status' => TicketReviewStatus::PENDING_REVIEW->value, 'comment' => $cleanComment],
                actor: $actor,
            );

            app(QaNotificationService::class)->notifyMembersWithPermission(
                project: $locked->project,
                permission: PermissionKey::TICKET_APPROVE,
                actor: $actor,
                event: 'ticket.resubmitted_for_review',
                title: "Ticket {$locked->code} resubmitted for review",
                body: $cleanComment,
                url: route('projects.tickets.show', [$locked->project, $locked]),
                dedupePrefix: "ticket:{$locked->id}:resubmit:".now()->format('YmdHisv'),
            );

            return $locked;
        });
    }
}

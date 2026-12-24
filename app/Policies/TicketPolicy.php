<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Enums\TicketReviewStatus;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;

class TicketPolicy
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    /**
     * All ticket access strictly requires ACTIVE project membership + scoped permission.
     * Global permissions (including `project.member.manage`) NEVER grant ticket access (D-05).
     */
    public function viewAny(User $user, Project $project): bool
    {
        return $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TICKET_VIEW);
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_VIEW);
    }

    public function create(User $user, Project $project): bool
    {
        return ! $project->isArchived()
            && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TICKET_CREATE);
    }

    /**
     * D-07: Core ticket fields are editable ONLY while `open` or `pending_approval`.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->status->allowsCoreFieldEdits()
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_UPDATE);
    }

    public function pick(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->status === TicketStatus::OPEN
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_PICK);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && ! $ticket->status->isTerminal()
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_ASSIGN);
    }

    public function markValid(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->status === TicketStatus::PICKED
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_MARK_VALID);
    }

    public function markInvalid(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->status === TicketStatus::PICKED
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_MARK_INVALID);
    }

    public function acceptInvalid(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->status === TicketStatus::INVALID_PENDING_QA_DECISION
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_CLOSE);
    }

    public function sendBackInvalid(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->status === TicketStatus::INVALID_PENDING_QA_DECISION
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_REOPEN);
    }

    public function resolve(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->status === TicketStatus::IN_PROGRESS
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_RESOLVE);
    }

    public function resume(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->status === TicketStatus::REOPENED
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_MARK_VALID);
    }

    public function reverify(User $user, Ticket $ticket): bool
    {
        if ($ticket->project->isArchived() || ! in_array($ticket->status, [TicketStatus::RESOLVED, TicketStatus::REVERIFICATION], true)) {
            return false;
        }

        if (! $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_REVERIFY)) {
            return false;
        }

        $assignedTesterId = $ticket->current_reverifier_id ?? $ticket->raised_by;

        return (int) $assignedTesterId === (int) $user->getKey();
    }

    public function reassignReverification(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && in_array($ticket->status, [TicketStatus::RESOLVED, TicketStatus::REVERIFICATION], true)
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_REASSIGN_REVERIFICATION);
    }

    /**
     * D-08b: Reopening `closed` or `closed_invalid` requires `ticket.reopen_closed`.
     */
    public function reopenClosed(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->status->isTerminal()
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_REOPEN_CLOSED);
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_COMMENT);
    }

    public function reviewTicket(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->review_status === TicketReviewStatus::PENDING_REVIEW
            && (int) $ticket->raised_by !== (int) $user->getKey()
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_APPROVE);
    }

    public function resubmitForReview(User $user, Ticket $ticket): bool
    {
        if ($ticket->project->isArchived() || $ticket->review_status !== TicketReviewStatus::NEEDS_CLARIFICATION) {
            return false;
        }

        return $ticket->project->hasActiveMember($user)
            && ((int) $ticket->raised_by === (int) $user->getKey()
                || $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_UPDATE));
    }

    public function closeCompleted(User $user, Ticket $ticket): bool
    {
        return ! $ticket->project->isArchived()
            && $ticket->review_status === TicketReviewStatus::APPROVED
            && ! $ticket->status->isTerminal()
            && in_array($ticket->status, [TicketStatus::OPEN, TicketStatus::REOPENED, TicketStatus::REVERIFICATION], true)
            && $this->scopeService->hasActiveProjectPermission($user, $ticket->project, PermissionKey::TICKET_CLOSE);
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return false;
    }
}

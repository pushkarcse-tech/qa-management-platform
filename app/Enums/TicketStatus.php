<?php

namespace App\Enums;

enum TicketStatus: string
{
    case PENDING_APPROVAL = 'pending_approval';
    case OPEN = 'open';
    case PICKED = 'picked';
    case INVALID_PENDING_QA_DECISION = 'invalid_pending_qa_decision';
    case CLOSED_INVALID = 'closed_invalid';
    case IN_PROGRESS = 'in_progress';
    case RESOLVED = 'resolved';
    case REVERIFICATION = 'reverification';
    case REOPENED = 'reopened';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_APPROVAL => 'Pending Approval',
            self::OPEN => 'Open',
            self::PICKED => 'Picked',
            self::INVALID_PENDING_QA_DECISION => 'Invalid (QA Review)',
            self::CLOSED_INVALID => 'Closed Invalid',
            self::IN_PROGRESS => 'In Progress',
            self::RESOLVED => 'Resolved',
            self::REVERIFICATION => 'Reverification',
            self::REOPENED => 'Reopened',
            self::CLOSED => 'Closed',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING_APPROVAL => 'warning',
            self::OPEN => 'info',
            self::PICKED => 'primary',
            self::INVALID_PENDING_QA_DECISION => 'warning',
            self::CLOSED_INVALID => 'neutral',
            self::IN_PROGRESS => 'primary',
            self::RESOLVED => 'success',
            self::REVERIFICATION => 'warning',
            self::REOPENED => 'danger',
            self::CLOSED => 'success',
        };
    }

    /**
     * D-07: Core reproduction fields are editable ONLY while `open` or `pending_approval`.
     */
    public function allowsCoreFieldEdits(): bool
    {
        return in_array($this, [self::OPEN, self::PENDING_APPROVAL], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::CLOSED, self::CLOSED_INVALID], true);
    }

    /**
     * D-08b: Invalid tickets are excluded from normal bug cycle-time metrics.
     */
    public function countsInCycleTime(): bool
    {
        return $this !== self::CLOSED_INVALID;
    }

    /**
     * Allowed outgoing transitions for the centralized state machine.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING_APPROVAL => [self::OPEN],
            self::OPEN => [self::PICKED, self::CLOSED],
            self::PICKED => [self::IN_PROGRESS, self::INVALID_PENDING_QA_DECISION],
            self::INVALID_PENDING_QA_DECISION => [self::CLOSED_INVALID, self::PICKED],
            self::IN_PROGRESS => [self::RESOLVED],
            self::RESOLVED => [self::REVERIFICATION],
            self::REVERIFICATION => [self::CLOSED, self::REOPENED],
            self::REOPENED => [self::IN_PROGRESS, self::CLOSED],
            self::CLOSED => [self::REOPENED],
            self::CLOSED_INVALID => [self::REOPENED],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}

<?php

namespace App\Enums;

enum TicketReviewStatus: string
{
    case PENDING_REVIEW = 'pending_review';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case NEEDS_CLARIFICATION = 'needs_clarification';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_REVIEW => 'Pending Review',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            self::NEEDS_CLARIFICATION => 'Needs Clarification',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING_REVIEW => 'warning',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
            self::NEEDS_CLARIFICATION => 'info',
        };
    }
}

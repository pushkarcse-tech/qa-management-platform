<?php

namespace App\Enums;

enum TestExecutionReviewStatus: string
{
    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case RETEST_REQUESTED = 'retest_requested';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending Review',
            self::ACCEPTED => 'Accepted',
            self::RETEST_REQUESTED => 'Retest Requested',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING => 'warning',
            self::ACCEPTED => 'success',
            self::RETEST_REQUESTED => 'danger',
        };
    }
}

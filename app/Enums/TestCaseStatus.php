<?php

namespace App\Enums;

enum TestCaseStatus: string
{
    case READY = 'ready';
    case ASSIGNED = 'assigned';
    case PASSED = 'passed';
    case FAILED = 'failed';
    case BLOCKED = 'blocked';
    case ACCEPTED = 'accepted';

    public function label(): string
    {
        return match ($this) {
            self::READY => 'Ready',
            self::ASSIGNED => 'Assigned',
            self::PASSED => 'Passed (Pending Review)',
            self::FAILED => 'Failed',
            self::BLOCKED => 'Blocked',
            self::ACCEPTED => 'Accepted',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::READY => 'neutral',
            self::ASSIGNED => 'info',
            self::PASSED => 'warning',
            self::FAILED => 'danger',
            self::BLOCKED => 'warning',
            self::ACCEPTED => 'success',
        };
    }
}

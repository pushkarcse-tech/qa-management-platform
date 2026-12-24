<?php

namespace App\Enums;

enum TestExecutionResult: string
{
    case PASS = 'pass';
    case FAIL = 'fail';
    case BLOCKED = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::PASS => 'Pass',
            self::FAIL => 'Fail',
            self::BLOCKED => 'Blocked',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PASS => 'success',
            self::FAIL => 'danger',
            self::BLOCKED => 'warning',
        };
    }

    public function requiresObservations(): bool
    {
        return in_array($this, [self::FAIL, self::BLOCKED], true);
    }
}

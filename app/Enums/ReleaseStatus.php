<?php

namespace App\Enums;

enum ReleaseStatus: string
{
    case DRAFT = 'draft';
    case PLANNED = 'planned';
    case IN_PROGRESS = 'in_progress';
    case READY_FOR_RELEASE = 'ready_for_release';
    case RELEASED = 'released';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::PLANNED => 'Planned',
            self::IN_PROGRESS => 'In Progress',
            self::READY_FOR_RELEASE => 'Ready for Release',
            self::RELEASED => 'Released',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::DRAFT => 'neutral',
            self::PLANNED => 'info',
            self::IN_PROGRESS => 'primary',
            self::READY_FOR_RELEASE => 'warning',
            self::RELEASED => 'success',
            self::CANCELLED => 'danger',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::RELEASED, self::CANCELLED], true);
    }

    public function allowsEdits(): bool
    {
        return ! $this->isTerminal();
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::DRAFT => [self::PLANNED, self::CANCELLED],
            self::PLANNED => [self::IN_PROGRESS, self::DRAFT, self::CANCELLED],
            self::IN_PROGRESS => [self::READY_FOR_RELEASE, self::PLANNED, self::CANCELLED],
            self::READY_FOR_RELEASE => [self::RELEASED, self::IN_PROGRESS, self::CANCELLED],
            self::RELEASED, self::CANCELLED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}

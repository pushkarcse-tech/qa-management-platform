<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'project_id',
    'ticket_id',
    'decision_type',
    'decision',
    'actor_id',
    'comment',
    'decided_at',
    'created_at',
])]
class TicketApproval extends Model
{
    public const string TYPE_TICKET_REVIEW = 'ticket_review';

    public const string TYPE_FINAL_COMPLETION = 'final_completion';

    public const string DECISION_APPROVED = 'approved';

    public const string DECISION_REJECTED = 'rejected';

    public const string DECISION_SENT_BACK = 'sent_back';

    public const null UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException('Ticket approval records are append-only and cannot be modified.');
        });

        static::deleting(static function (): void {
            throw new LogicException('Ticket approval records are append-only and cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

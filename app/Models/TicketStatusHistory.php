<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['ticket_id', 'from_status', 'to_status', 'actor_id', 'comment', 'metadata', 'created_at'])]
class TicketStatusHistory extends Model
{
    public $table = 'ticket_status_history';

    public const null UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException('Ticket status history is append-only.');
        });

        static::deleting(static function (): void {
            throw new LogicException('Ticket status history is append-only.');
        });
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['group_id', 'sender_id', 'body', 'ticket_id', 'created_at'])]
class ChatMessage extends Model
{
    public const null UPDATED_AT = null;

    protected static function booted(): void
    {
        // Messages are retained for audit/retention policy (D-14).
        static::deleting(static function (): void {
            throw new LogicException('Chat messages are retained and cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ChatGroup::class, 'group_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}

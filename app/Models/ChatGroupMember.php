<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'group_id',
    'user_id',
    'group_role',
    'joined_at',
    'history_access_from',
    'history_after_message_id',
    'removed_at',
    'added_by',
    'removed_by',
    'created_at',
])]
class ChatGroupMember extends Model
{
    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'history_after_message_id' => 'integer',
            'joined_at' => 'datetime',
            'history_access_from' => 'datetime',
            'removed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ChatGroup::class, 'group_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->removed_at === null;
    }
}

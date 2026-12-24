<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['group_id', 'user_id', 'membership_id', 'last_read_message_id', 'updated_at'])]
class ChatGroupRead extends Model
{
    public const null CREATED_AT = null;

    protected function casts(): array
    {
        return [
            'last_read_message_id' => 'integer',
            'updated_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ChatGroup::class, 'group_id');
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(ChatGroupMember::class, 'membership_id');
    }
}

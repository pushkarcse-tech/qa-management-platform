<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ticket_id',
    'original_tester_id',
    'assigned_tester_id',
    'reassigned_by',
    'reassignment_reason',
    'result',
    'comment',
    'decided_by',
    'decided_at',
    'created_at',
])]
class TicketReverification extends Model
{
    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function originalTester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'original_tester_id');
    }

    public function assignedTester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_tester_id');
    }

    public function reassignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reassigned_by');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}

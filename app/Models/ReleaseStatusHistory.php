<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ReleaseStatusHistory extends Model
{
    public $timestamps = false;

    protected $table = 'release_status_history';

    protected $fillable = [
        'release_id',
        'from_status',
        'to_status',
        'actor_id',
        'comment',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException('Release status history is append-only.');
        });
        static::deleting(static function (): void {
            throw new LogicException('Release status history is append-only.');
        });
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(Release::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

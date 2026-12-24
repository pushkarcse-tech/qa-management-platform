<?php

namespace App\Models;

use App\Enums\ReleaseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Release extends Model
{
    protected $fillable = [
        'project_id',
        'name',
        'version',
        'description',
        'status',
        'planned_release_date',
        'actual_release_date',
        'created_by',
        'published_by',
        'released_at',
    ];

    protected static function booted(): void
    {
        static::deleting(static function (): void {
            throw new LogicException('Releases preserve history and cannot be permanently deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'status' => ReleaseStatus::class,
            'planned_release_date' => 'date',
            'actual_release_date' => 'date',
            'released_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ReleaseStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class, 'release_tickets')
            ->withPivot(['added_by', 'created_at'])
            ->orderByDesc('tickets.id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'attachable_id')
            ->where('attachable_type', Attachment::TYPE_RELEASE)
            ->whereNull('archived_at')
            ->orderByDesc('id');
    }
}

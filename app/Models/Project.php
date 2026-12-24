<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

#[Fillable([
    'name',
    'code',
    'description',
    'start_date',
    'timezone',
])]
class Project extends Model
{
    protected static function booted(): void
    {
        // D-25: Projects are archive-only and must never be permanently deleted.
        static::deleting(static function (): void {
            throw new LogicException('Projects cannot be permanently deleted. Archive the project instead (D-25).');
        });
    }

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'start_date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::ACTIVE->value);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::ARCHIVED->value);
    }

    public function isArchived(): bool
    {
        return $this->status === ProjectStatus::ARCHIVED;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function activeMembers(): HasMany
    {
        return $this->hasMany(ProjectMember::class)->where('status', ProjectMember::STATUS_ACTIVE);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(ProjectModule::class)->orderBy('name');
    }

    public function severities(): HasMany
    {
        return $this->hasMany(ProjectSeverity::class)->orderBy('sort_order')->orderBy('name');
    }

    public function priorities(): HasMany
    {
        return $this->hasMany(ProjectPriority::class)->orderBy('sort_order')->orderBy('name');
    }

    public function environments(): HasMany
    {
        return $this->hasMany(ProjectEnvironment::class)->orderBy('sort_order')->orderBy('name');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function testCases(): HasMany
    {
        return $this->hasMany(TestCase::class);
    }

    public function releases(): HasMany
    {
        return $this->hasMany(Release::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)
            ->where('attachable_type', Attachment::TYPE_PROJECT)
            ->where('attachable_id', $this->getKey())
            ->whereNull('archived_at')
            ->orderByDesc('id');
    }

    public function hasActiveMember(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $this->members()
            ->where('user_id', $user->getKey())
            ->where('status', ProjectMember::STATUS_ACTIVE)
            ->exists();
    }
}

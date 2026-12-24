<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Centralized private attachment record (D-16b).
 *
 * Physical records are archived (never hard-deleted) to preserve audit & QA evidence history.
 */
class Attachment extends Model
{
    public const string TYPE_PROJECT = 'project';

    public const string TYPE_TICKET = 'ticket';

    public const string TYPE_TEST_EXECUTION = 'test_execution';

    public const string TYPE_RELEASE = 'release';

    public const UPDATED_AT = null;

    protected $fillable = [
        'project_id',
        'attachable_type',
        'attachable_id',
        'disk',
        'storage_path',
        'original_filename',
        'mime_type',
        'extension',
        'size_bytes',
        'sha256',
        'uploaded_by',
        'archived_at',
        'archived_by',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::deleting(static function (): void {
            throw new LogicException('Attachments are archived, never permanently deleted (D-16b).');
        });
    }

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'archived_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Attachment>  $query
     * @return Builder<Attachment>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isInlinePreviewable(): bool
    {
        return in_array($this->mime_type, [
            'image/png',
            'image/jpeg',
            'image/webp',
            'image/gif',
            'application/pdf',
            'text/plain',
            'text/csv',
            'application/json',
        ], true) && ! in_array($this->extension, ['zip', 'html', 'htm', 'svg', 'php'], true);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/') && $this->isInlinePreviewable();
    }

    public function humanSize(): string
    {
        $bytes = $this->size_bytes;
        if ($bytes < 1024) {
            return "{$bytes} B";
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / 1048576, 1).' MB';
    }
}

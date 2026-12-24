<?php

namespace App\Models;

use App\Enums\TestExecutionResult;
use App\Enums\TestExecutionReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

#[Fillable([
    'project_id',
    'test_case_id',
    'execution_no',
    'executed_by',
    'result',
    'observations',
    'executed_at',
    'review_status',
    'reviewed_by',
    'review_comment',
    'reviewed_at',
    'created_at',
])]
class TestExecution extends Model
{
    public const null UPDATED_AT = null;

    protected static function booted(): void
    {
        // Execution history is preserved forever and must never be deleted.
        static::deleting(static function (): void {
            throw new LogicException('Test execution records preserve QA history and cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'execution_no' => 'integer',
            'result' => TestExecutionResult::class,
            'review_status' => TestExecutionReviewStatus::class,
            'executed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function testCase(): BelongsTo
    {
        return $this->belongsTo(TestCase::class);
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'attachable_id')
            ->where('attachable_type', Attachment::TYPE_TEST_EXECUTION)
            ->whereNull('archived_at')
            ->orderByDesc('id');
    }

    public function isPendingReview(): bool
    {
        return $this->review_status === TestExecutionReviewStatus::PENDING;
    }
}

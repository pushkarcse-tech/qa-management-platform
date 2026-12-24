<?php

namespace App\Models;

use App\Enums\TestCaseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class TestCase extends Model
{
    protected static function booted(): void
    {
        static::deleting(static function (): void {
            throw new LogicException('Test cases preserve QA history and cannot be permanently deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'status' => TestCaseStatus::class,
            'case_no' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(ProjectPriority::class, 'priority_id');
    }

    public function assignedTester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_tester_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function history(): HasMany
    {
        return $this->hasMany(TestCaseHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function executions(): HasMany
    {
        return $this->hasMany(TestExecution::class)->orderByDesc('execution_no');
    }

    public function latestExecution(): HasOne
    {
        return $this->hasOne(TestExecution::class)->latestOfMany('execution_no');
    }
}

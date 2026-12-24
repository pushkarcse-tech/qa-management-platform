<?php

namespace App\Models;

use App\Enums\TicketReviewStatus;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Ticket extends Model
{
    protected static function booted(): void
    {
        // Tickets preserve immutable defect history and must not be hard-deleted.
        static::deleting(static function (): void {
            throw new LogicException('Tickets cannot be permanently deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'review_status' => TicketReviewStatus::class,
            'ticket_no' => 'integer',
            'reopen_count' => 'integer',
            'raised_at' => 'datetime',
            'picked_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(ProjectModule::class, 'module_id');
    }

    public function severity(): BelongsTo
    {
        return $this->belongsTo(ProjectSeverity::class, 'severity_id');
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(ProjectPriority::class, 'priority_id');
    }

    public function environment(): BelongsTo
    {
        return $this->belongsTo(ProjectEnvironment::class, 'environment_id');
    }

    public function raiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_assignee_id');
    }

    public function reverifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_reverifier_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class)->orderByDesc('assigned_at')->orderByDesc('id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function validations(): HasMany
    {
        return $this->hasMany(TicketValidation::class)->orderByDesc('decided_at')->orderByDesc('id');
    }

    public function reverifications(): HasMany
    {
        return $this->hasMany(TicketReverification::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->orderBy('created_at')->orderBy('id');
    }

    public function testCases(): HasMany
    {
        return $this->hasMany(TestCase::class)->orderBy('case_no');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(TicketApproval::class)->orderByDesc('decided_at')->orderByDesc('id');
    }

    public function releases(): BelongsToMany
    {
        return $this->belongsToMany(Release::class, 'release_tickets')
            ->withPivot(['added_by', 'created_at'])
            ->orderByDesc('releases.id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'attachable_id')
            ->where('attachable_type', Attachment::TYPE_TICKET)
            ->whereNull('archived_at')
            ->orderByDesc('id');
    }
}

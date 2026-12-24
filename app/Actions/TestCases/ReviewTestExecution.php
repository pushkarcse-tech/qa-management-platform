<?php

namespace App\Actions\TestCases;

use App\Enums\PermissionKey;
use App\Enums\TestCaseStatus;
use App\Enums\TestExecutionResult;
use App\Enums\TestExecutionReviewStatus;
use App\Models\TestCase;
use App\Models\TestCaseHistory;
use App\Models\TestExecution;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReviewTestExecution
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, TestExecution $execution, bool $accept, ?string $comment = null): TestExecution
    {
        $project = $execution->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TEST_EXECUTION_REVIEW)) {
            throw new AuthorizationException('You are not authorized to review test executions in this project.');
        }

        // Strict business rule: a tester must NEVER approve or review their own execution.
        if ((int) $execution->executed_by === (int) $actor->getKey()) {
            throw new AuthorizationException('You cannot review or approve your own test execution.');
        }

        $cleanComment = $comment !== null ? trim($comment) : '';

        if (! $accept && $cleanComment === '') {
            throw ValidationException::withMessages([
                'review_comment' => __('A review comment is mandatory when requesting a retest.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $execution, $accept, $cleanComment): TestExecution {
            /** @var TestExecution $lockedExec */
            $lockedExec = TestExecution::query()->whereKey($execution->getKey())->lockForUpdate()->firstOrFail();

            if (! $lockedExec->isPendingReview()) {
                throw ValidationException::withMessages([
                    'review_status' => __('This execution has already been reviewed.'),
                ]);
            }

            /** @var TestCase $lockedCase */
            $lockedCase = TestCase::query()->whereKey($lockedExec->test_case_id)->lockForUpdate()->firstOrFail();

            $newReviewStatus = $accept
                ? TestExecutionReviewStatus::ACCEPTED
                : TestExecutionReviewStatus::RETEST_REQUESTED;

            $lockedExec->forceFill([
                'review_status' => $newReviewStatus,
                'reviewed_by' => $actor->getKey(),
                'review_comment' => $cleanComment !== '' ? $cleanComment : null,
                'reviewed_at' => now(),
            ])->save();

            if ($accept && $lockedExec->result === TestExecutionResult::PASS) {
                $lockedCase->forceFill(['status' => TestCaseStatus::ACCEPTED])->save();
            } elseif (! $accept) {
                $lockedCase->forceFill(['status' => TestCaseStatus::ASSIGNED])->save();
            }

            TestCaseHistory::query()->create([
                'test_case_id' => $lockedCase->getKey(),
                'event_type' => $accept ? 'execution_accepted' : 'retest_requested',
                'actor_id' => $actor->getKey(),
                'comment' => "Execution #{$lockedExec->execution_no} {$newReviewStatus->label()}".($cleanComment !== '' ? " — {$cleanComment}" : ''),
                'metadata' => ['execution_id' => $lockedExec->getKey(), 'review_status' => $newReviewStatus->value],
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: $accept ? 'test_execution.accepted' : 'test_execution.retest_requested',
                subject: $lockedExec,
                oldValues: ['review_status' => TestExecutionReviewStatus::PENDING->value],
                newValues: [
                    'test_case_code' => $lockedCase->code,
                    'project_id' => $lockedCase->project_id,
                    'review_status' => $newReviewStatus->value,
                    'comment' => $cleanComment !== '' ? $cleanComment : null,
                ],
                actor: $actor,
            );

            $notifier = app(QaNotificationService::class);
            $notifier->notifyUser(
                project: $lockedCase->project,
                recipient: User::query()->find($lockedExec->executed_by),
                actor: $actor,
                event: $accept ? 'execution.accepted' : 'execution.retest_requested',
                title: $accept
                    ? "{$lockedCase->code} #{$lockedExec->execution_no} accepted"
                    : "Retest requested: {$lockedCase->code} #{$lockedExec->execution_no}",
                body: $cleanComment !== '' ? $cleanComment : ($accept ? 'Your execution result was accepted.' : 'Please execute again.'),
                url: route('projects.test-cases.show', [$lockedCase->project, $lockedCase]),
                dedupeKey: "exec:{$lockedExec->id}:reviewed:{$newReviewStatus->value}",
            );

            return $lockedExec;
        });
    }
}

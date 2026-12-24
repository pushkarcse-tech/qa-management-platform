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
use App\Services\Content\RichTextSanitizer;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class SubmitTestExecution
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
        private readonly RichTextSanitizer $sanitizer,
    ) {}

    public function handle(User $actor, TestCase $testCase, string $result, ?string $observations = null): TestExecution
    {
        $project = $testCase->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TEST_EXECUTION_CREATE)) {
            throw new AuthorizationException('You are not authorized to execute test cases in this project.');
        }

        if ($testCase->assigned_tester_id === null || (int) $testCase->assigned_tester_id !== (int) $actor->getKey()) {
            throw new AuthorizationException('You can only execute test cases assigned to you.');
        }

        $cleanObs = $this->sanitizer->sanitize($observations);

        $validated = Validator::make([
            'result' => strtolower(trim($result)),
            'observations' => $cleanObs,
        ], [
            'result' => ['required', Rule::in(array_map(static fn (TestExecutionResult $r): string => $r->value, TestExecutionResult::cases()))],
            'observations' => ['nullable', 'string', 'max:15000'],
        ])->validate();

        $enumResult = TestExecutionResult::from($validated['result']);
        $cleanObservations = $validated['observations'];

        if ($enumResult->requiresObservations() && $cleanObservations === '') {
            throw ValidationException::withMessages([
                'observations' => __("Observations are mandatory when submitting a {$enumResult->label()} result."),
            ]);
        }

        return DB::transaction(function () use ($actor, $testCase, $enumResult, $cleanObservations): TestExecution {
            /** @var TestCase $lockedCase */
            $lockedCase = TestCase::query()->whereKey($testCase->getKey())->lockForUpdate()->firstOrFail();

            if ((int) $lockedCase->assigned_tester_id !== (int) $actor->getKey()) {
                throw new AuthorizationException('This test case is no longer assigned to you.');
            }

            $nextNo = ((int) TestExecution::query()
                ->where('test_case_id', $lockedCase->getKey())
                ->lockForUpdate()
                ->max('execution_no')) + 1;

            $now = now();

            $execution = TestExecution::query()->create([
                'project_id' => $lockedCase->project_id,
                'test_case_id' => $lockedCase->getKey(),
                'execution_no' => $nextNo,
                'executed_by' => $actor->getKey(),
                'result' => $enumResult,
                'observations' => $cleanObservations !== '' ? $cleanObservations : null,
                'executed_at' => $now,
                'review_status' => TestExecutionReviewStatus::PENDING,
                'created_at' => $now,
            ]);

            $caseStatus = match ($enumResult) {
                TestExecutionResult::PASS => TestCaseStatus::PASSED,
                TestExecutionResult::FAIL => TestCaseStatus::FAILED,
                TestExecutionResult::BLOCKED => TestCaseStatus::BLOCKED,
            };

            $lockedCase->forceFill(['status' => $caseStatus])->save();

            $plainSummary = trim(html_entity_decode(strip_tags($cleanObservations), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            TestCaseHistory::query()->create([
                'test_case_id' => $lockedCase->getKey(),
                'event_type' => 'execution_submitted',
                'actor_id' => $actor->getKey(),
                'comment' => "Execution #{$nextNo}: {$enumResult->label()}".($plainSummary !== '' ? " — {$plainSummary}" : ''),
                'metadata' => ['execution_id' => $execution->getKey(), 'result' => $enumResult->value],
                'created_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'test_execution.submitted',
                subject: $execution,
                newValues: [
                    'test_case_code' => $lockedCase->code,
                    'project_id' => $lockedCase->project_id,
                    'execution_no' => $nextNo,
                    'result' => $enumResult->value,
                ],
                actor: $actor,
            );

            app(QaNotificationService::class)->notifyMembersWithPermission(
                project: $lockedCase->project,
                permission: PermissionKey::TEST_EXECUTION_REVIEW,
                actor: $actor,
                event: 'execution.awaiting_review',
                title: "Execution ready for review: {$lockedCase->code} #{$nextNo}",
                body: "{$actor->name} submitted {$enumResult->label()} on \"{$lockedCase->title}\".",
                url: route('projects.test-cases.show', [$lockedCase->project, $lockedCase]),
                dedupePrefix: "exec:{$execution->id}:submitted",
            );

            return $execution;
        });
    }
}

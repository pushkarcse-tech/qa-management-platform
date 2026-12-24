<?php

namespace App\Actions\TestCases;

use App\Enums\PermissionKey;
use App\Enums\TestCaseStatus;
use App\Models\TestCase;
use App\Models\TestCaseHistory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AssignTestCase
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, TestCase $testCase, User $tester, ?string $reason = null): TestCase
    {
        $project = $testCase->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TEST_CASE_ASSIGN)) {
            throw new AuthorizationException('You are not authorized to assign test cases in this project.');
        }

        if (! $project->hasActiveMember($tester)
            || ! $this->scopeService->hasActiveProjectPermission($tester, $project, PermissionKey::TEST_EXECUTION_CREATE)) {
            throw ValidationException::withMessages([
                'assigned_tester_id' => __('Test cases may only be assigned to active QA Testers in the same project.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $testCase, $tester, $reason): TestCase {
            /** @var TestCase $locked */
            $locked = TestCase::query()->whereKey($testCase->getKey())->lockForUpdate()->firstOrFail();

            $fromId = $locked->assigned_tester_id;
            $newStatus = $locked->status === TestCaseStatus::READY ? TestCaseStatus::ASSIGNED : $locked->status;

            $locked->forceFill([
                'assigned_tester_id' => $tester->getKey(),
                'status' => $newStatus,
            ])->save();

            TestCaseHistory::query()->create([
                'test_case_id' => $locked->getKey(),
                'event_type' => 'assigned',
                'actor_id' => $actor->getKey(),
                'from_user_id' => $fromId,
                'to_user_id' => $tester->getKey(),
                'comment' => $reason !== null && trim($reason) !== '' ? trim($reason) : "Assigned to {$tester->name}",
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'test_case.assigned',
                subject: $locked,
                oldValues: ['assigned_tester_id' => $fromId],
                newValues: ['assigned_tester_id' => $tester->getKey(), 'reason' => $reason],
                actor: $actor,
            );

            return $locked;
        });
    }
}

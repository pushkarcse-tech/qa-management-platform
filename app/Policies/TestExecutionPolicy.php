<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\TestCase;
use App\Models\TestExecution;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;

class TestExecutionPolicy
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    /**
     * Only the actively assigned QA Tester in the same project may execute a test case.
     */
    public function create(User $user, TestCase $testCase): bool
    {
        return ! $testCase->project->isArchived()
            && $testCase->assigned_tester_id !== null
            && (int) $testCase->assigned_tester_id === (int) $user->getKey()
            && $this->scopeService->hasActiveProjectPermission($user, $testCase->project, PermissionKey::TEST_EXECUTION_CREATE);
    }

    /**
     * Only a QA Manager holding `test_execution.review` in the same project may review,
     * and NEVER the same user who executed the test (strict self-approval block!).
     */
    public function review(User $user, TestExecution $execution): bool
    {
        return ! $execution->project->isArchived()
            && $execution->isPendingReview()
            && (int) $execution->executed_by !== (int) $user->getKey()
            && $this->scopeService->hasActiveProjectPermission($user, $execution->project, PermissionKey::TEST_EXECUTION_REVIEW);
    }

    public function delete(User $user, TestExecution $execution): bool
    {
        return false;
    }
}

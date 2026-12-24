<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Enums\TicketReviewStatus;
use App\Models\Project;
use App\Models\TestCase;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;

class TestCasePolicy
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    public function viewAny(User $user, Project $project): bool
    {
        return $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_CASE_VIEW);
    }

    /**
     * QA Managers (holding `test_case.assign` or `test_case.create`) can view all project test cases.
     * QA Testers can view test cases assigned to them.
     * D-05: Zero global Super Admin bypass.
     */
    public function view(User $user, TestCase $testCase): bool
    {
        $project = $testCase->project;

        if (! $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_CASE_VIEW)) {
            return false;
        }

        if ($this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_CASE_ASSIGN)
            || $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_CASE_CREATE)) {
            return true;
        }

        return (int) $testCase->assigned_tester_id === (int) $user->getKey();
    }

    public function create(User $user, Project $project, ?Ticket $ticket = null): bool
    {
        if ($project->isArchived()
            || ! $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_CASE_CREATE)) {
            return false;
        }

        if ($ticket !== null) {
            return (int) $ticket->project_id === (int) $project->getKey()
                && $ticket->review_status === TicketReviewStatus::APPROVED;
        }

        return true;
    }

    public function update(User $user, TestCase $testCase): bool
    {
        return ! $testCase->project->isArchived()
            && $this->scopeService->hasActiveProjectPermission($user, $testCase->project, PermissionKey::TEST_CASE_UPDATE);
    }

    public function assign(User $user, TestCase $testCase): bool
    {
        return ! $testCase->project->isArchived()
            && $this->scopeService->hasActiveProjectPermission($user, $testCase->project, PermissionKey::TEST_CASE_ASSIGN);
    }

    public function delete(User $user, TestCase $testCase): bool
    {
        return false;
    }
}

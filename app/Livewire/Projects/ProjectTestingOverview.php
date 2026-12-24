<?php

namespace App\Livewire\Projects;

use App\Enums\PermissionKey;
use App\Enums\TestCaseStatus;
use App\Enums\TestExecutionReviewStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\TestCase;
use App\Models\TestExecution;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectTestingOverview extends Component
{
    use WithPagination;

    public Project $project;

    public string $statusFilter = '';

    public string $testerFilter = '';

    public function mount(Project $project, PermissionScopeService $scopeService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_unless(
            $scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TEST_CASE_ASSIGN)
                || $scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TEST_EXECUTION_REVIEW),
            403,
        );

        $this->project = $project;
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTesterFilter(): void
    {
        $this->resetPage();
    }

    public function render(PermissionScopeService $scopeService): View
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_unless(
            $scopeService->hasActiveProjectPermission($actor, $this->project, PermissionKey::TEST_CASE_ASSIGN)
                || $scopeService->hasActiveProjectPermission($actor, $this->project, PermissionKey::TEST_EXECUTION_REVIEW),
            403,
        );

        $allCases = TestCase::query()->where('project_id', $this->project->getKey());
        $stats = [
            'total' => (clone $allCases)->count(),
            'accepted' => (clone $allCases)->where('status', TestCaseStatus::ACCEPTED->value)->count(),
            'failed' => (clone $allCases)->where('status', TestCaseStatus::FAILED->value)->count(),
            'blocked' => (clone $allCases)->where('status', TestCaseStatus::BLOCKED->value)->count(),
            'pendingReviews' => TestExecution::query()
                ->where('project_id', $this->project->getKey())
                ->where('review_status', TestExecutionReviewStatus::PENDING->value)
                ->count(),
        ];

        $pendingExecutions = TestExecution::query()
            ->with(['testCase.ticket', 'executor'])
            ->where('project_id', $this->project->getKey())
            ->where('review_status', TestExecutionReviewStatus::PENDING->value)
            ->orderBy('executed_at')
            ->limit(15)
            ->get();

        $casesQuery = TestCase::query()
            ->with(['ticket', 'priority', 'assignedTester', 'latestExecution'])
            ->where('project_id', $this->project->getKey())
            ->orderByDesc('updated_at');

        if ($this->statusFilter !== '') {
            $casesQuery->where('status', $this->statusFilter);
        }

        if ($this->testerFilter === 'unassigned') {
            $casesQuery->whereNull('assigned_tester_id');
        } elseif ($this->testerFilter !== '') {
            $casesQuery->where('assigned_tester_id', (int) $this->testerFilter);
        }

        $testers = $this->project->members()
            ->with('user')
            ->where('status', ProjectMember::STATUS_ACTIVE)
            ->get()
            ->pluck('user')
            ->filter(fn (?User $u): bool => $u !== null && $u->is_active && $scopeService->hasActiveProjectPermission($u, $this->project, PermissionKey::TEST_EXECUTION_CREATE))
            ->values();

        // Many-to-one workload counts per QA Tester (zero arbitrary 1-case cap!)
        $workload = [];
        foreach ($testers as $tester) {
            $base = TestCase::query()
                ->where('project_id', $this->project->getKey())
                ->where('assigned_tester_id', $tester->getKey());
            $total = (clone $base)->count();
            $accepted = (clone $base)->where('status', TestCaseStatus::ACCEPTED->value)->count();
            $failedBlocked = (clone $base)->whereIn('status', [TestCaseStatus::FAILED->value, TestCaseStatus::BLOCKED->value])->count();
            $pending = $total - $accepted - $failedBlocked;

            $workload[] = [
                'tester' => $tester,
                'total' => $total,
                'pending' => max(0, $pending),
                'failedBlocked' => $failedBlocked,
                'accepted' => $accepted,
            ];
        }

        return view('livewire.projects.project-testing-overview', [
            'stats' => $stats,
            'pendingExecutions' => $pendingExecutions,
            'testCases' => $casesQuery->paginate(20),
            'statuses' => TestCaseStatus::cases(),
            'testers' => $testers,
            'workload' => $workload,
        ]);
    }
}

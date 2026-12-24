<?php

namespace App\Livewire\TestCases;

use App\Actions\TestCases\AssignTestCase;
use App\Actions\TestCases\ReviewTestExecution;
use App\Actions\TestCases\SubmitTestExecution;
use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\TestCase;
use App\Models\TestExecution;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class TestCaseDetail extends Component
{
    public Project $project;

    public TestCase $testCase;

    public string $assignTesterId = '';

    public string $assignReason = '';

    public string $executionResult = 'pass';

    public string $executionObservations = '';

    public string $reviewComment = '';

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(Project $project, TestCase $testCase): void
    {
        abort_unless((int) $testCase->project_id === (int) $project->getKey(), 404);
        $this->authorize('view', $testCase);

        $this->project = $project;
        $this->testCase = $testCase;
    }

    public function assignTester(AssignTestCase $action): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->authorize('assign', $this->testCase);

        /** @var User $actor */
        $actor = Auth::user();
        $tester = $this->assignTesterId !== '' ? User::query()->findOrFail((int) $this->assignTesterId) : null;

        try {
            $this->testCase = $action->handle($actor, $this->testCase, $tester, $this->assignReason);
            $this->assignTesterId = '';
            $this->assignReason = '';
            $this->feedbackMessage = $tester !== null ? "Test case assigned to {$tester->name}." : 'Test case unassigned.';
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function unassignTester(AssignTestCase $action): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->authorize('assign', $this->testCase);

        /** @var User $actor */
        $actor = Auth::user();
        $this->testCase = $action->handle($actor, $this->testCase, null, $this->assignReason);
        $this->assignTesterId = '';
        $this->assignReason = '';
        $this->feedbackMessage = 'Test case unassigned.';
    }

    public function submitExecution(SubmitTestExecution $action): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->authorize('create', [TestExecution::class, $this->testCase]);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $execution = $action->handle($actor, $this->testCase, $this->executionResult, $this->executionObservations);
            $this->executionObservations = '';
            $this->feedbackMessage = "Execution #{$execution->execution_no} ({$execution->result->label()}) submitted for review.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function reviewExecution(int $executionId, bool $accept, ReviewTestExecution $action): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;

        $execution = TestExecution::query()
            ->where('test_case_id', $this->testCase->getKey())
            ->whereKey($executionId)
            ->firstOrFail();

        $this->authorize('review', $execution);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $updated = $action->handle($actor, $execution, $accept, $this->reviewComment);
            $this->reviewComment = '';
            $this->feedbackMessage = "Execution #{$updated->execution_no} marked {$updated->review_status->label()}.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function render(PermissionScopeService $scopeService): View
    {
        $this->testCase = TestCase::query()
            ->with([
                'project',
                'ticket',
                'priority',
                'assignedTester',
                'creator',
                'executions.executor',
                'executions.reviewer',
                'history.actor',
                'history.fromUser',
                'history.toUser',
            ])
            ->where('project_id', $this->project->getKey())
            ->whereKey($this->testCase->getKey())
            ->firstOrFail();

        $this->authorize('view', $this->testCase);

        $testers = $this->project->members()
            ->with('user')
            ->where('status', ProjectMember::STATUS_ACTIVE)
            ->get()
            ->pluck('user')
            ->filter(fn (?User $u): bool => $u !== null && $u->is_active && $scopeService->hasActiveProjectPermission($u, $this->project, PermissionKey::TEST_EXECUTION_CREATE))
            ->values();

        return view('livewire.test-cases.test-case-detail', [
            'testers' => $testers,
        ]);
    }
}

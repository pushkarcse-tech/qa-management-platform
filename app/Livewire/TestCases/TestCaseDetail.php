<?php

namespace App\Livewire\TestCases;

use App\Actions\TestCases\AssignTestCase;
use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\TestCase;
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

        if ($this->assignTesterId === '') {
            $this->errorMessage = 'Select an active QA Tester in this project.';

            return;
        }

        /** @var User $actor */
        $actor = Auth::user();
        $tester = User::query()->findOrFail((int) $this->assignTesterId);

        try {
            $this->testCase = $action->handle($actor, $this->testCase, $tester, $this->assignReason);
            $this->assignTesterId = '';
            $this->assignReason = '';
            $this->feedbackMessage = "Test case assigned to {$tester->name}.";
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

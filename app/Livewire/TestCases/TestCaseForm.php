<?php

namespace App\Livewire\TestCases;

use App\Actions\TestCases\AssignTestCase;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\UpdateTestCase;
use App\Enums\PermissionKey;
use App\Enums\TicketReviewStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\TestCase;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class TestCaseForm extends Component
{
    public Project $project;

    public Ticket $ticket;

    public ?TestCase $testCase = null;

    public string $title = '';

    public string $description = '';

    public string $preconditions = '';

    public string $testSteps = '';

    public string $expectedResult = '';

    public string $priorityId = '';

    public string $assignedTesterId = '';

    public function mount(Project $project, ?Ticket $ticket = null, ?TestCase $testCase = null): void
    {
        $this->project = $project;
        $this->testCase = $testCase;

        if ($testCase !== null) {
            abort_unless((int) $testCase->project_id === (int) $project->getKey(), 404);
            $this->authorize('update', $testCase);
            $this->ticket = $testCase->ticket;
            $this->title = $testCase->title;
            $this->description = (string) ($testCase->description ?? '');
            $this->preconditions = (string) ($testCase->preconditions ?? '');
            $this->testSteps = $testCase->test_steps;
            $this->expectedResult = $testCase->expected_result;
            $this->priorityId = (string) $testCase->priority_id;
            $this->assignedTesterId = (string) ($testCase->assigned_tester_id ?? '');
        } else {
            abort_unless($ticket !== null && (int) $ticket->project_id === (int) $project->getKey(), 404);
            $this->authorize('create', [TestCase::class, $project]);
            $this->ticket = $ticket;
            $defaultPriority = $project->priorities()->where('is_active', true)->where('code', 'p3')->first()
                ?? $project->priorities()->where('is_active', true)->first();
            $this->priorityId = (string) ($defaultPriority?->getKey() ?? '');
        }
    }

    public function save(CreateTestCase $createAction, UpdateTestCase $updateAction, AssignTestCase $assignAction): mixed
    {
        $this->resetErrorBag();

        /** @var User $actor */
        $actor = Auth::user();

        $payload = [
            'title' => $this->title,
            'description' => $this->description,
            'preconditions' => $this->preconditions,
            'test_steps' => $this->testSteps,
            'expected_result' => $this->expectedResult,
            'priority_id' => $this->priorityId !== '' ? (int) $this->priorityId : null,
            'assigned_tester_id' => $this->assignedTesterId !== '' ? (int) $this->assignedTesterId : null,
        ];

        try {
            if ($this->testCase !== null) {
                $this->authorize('update', $this->testCase);
                $saved = $updateAction->handle($actor, $this->testCase, $payload);

                $newTesterId = $this->assignedTesterId !== '' ? (int) $this->assignedTesterId : null;
                if ($newTesterId !== $saved->assigned_tester_id && $actor->can('assign', $saved)) {
                    $tester = $newTesterId !== null ? User::query()->findOrFail($newTesterId) : null;
                    $saved = $assignAction->handle($actor, $saved, $tester, 'Updated via test case edit');
                }

                session()->flash('status', "Test case {$saved->code} updated.");
            } else {
                $this->authorize('create', [TestCase::class, $this->project]);
                $this->ticket = $this->ticket->fresh();

                if ($this->ticket->review_status !== TicketReviewStatus::APPROVED) {
                    throw ValidationException::withMessages([
                        'ticket' => __('Test cases can only be created for approved tickets. Current review status: :status.', [
                            'status' => $this->ticket->review_status->label(),
                        ]),
                    ]);
                }

                $saved = $createAction->handle($actor, $this->ticket, $payload);
                session()->flash('status', "Test case {$saved->code} created.");
            }
        } catch (ValidationException $e) {
            $map = [
                'test_steps' => 'testSteps',
                'expected_result' => 'expectedResult',
                'priority_id' => 'priorityId',
                'assigned_tester_id' => 'assignedTesterId',
            ];

            foreach ($e->errors() as $field => $messages) {
                $this->addError($map[$field] ?? $field, $messages[0]);
            }

            return null;
        }

        return redirect()->route('projects.test-cases.show', [$this->project, $saved]);
    }

    public function render(PermissionScopeService $scopeService): View
    {
        if ($this->testCase !== null) {
            $this->authorize('update', $this->testCase);
        } else {
            $this->authorize('create', [TestCase::class, $this->project]);
            $this->ticket = $this->ticket->fresh();
        }

        $testers = $this->project->members()
            ->with('user')
            ->where('status', ProjectMember::STATUS_ACTIVE)
            ->get()
            ->pluck('user')
            ->filter(fn (?User $u): bool => $u !== null && $u->is_active && $scopeService->hasActiveProjectPermission($u, $this->project, PermissionKey::TEST_EXECUTION_CREATE))
            ->values();

        return view('livewire.test-cases.test-case-form', [
            'priorities' => $this->project->priorities()->where('is_active', true)->get(),
            'testers' => $testers,
            'isEditing' => $this->testCase !== null,
            'creationBlocked' => $this->testCase === null && $this->ticket->review_status !== TicketReviewStatus::APPROVED,
        ]);
    }
}

<?php

namespace App\Livewire\Tickets;

use App\Actions\Tickets\AddTicketComment;
use App\Actions\Tickets\CompleteTicketTesting;
use App\Actions\Tickets\PickTicket;
use App\Actions\Tickets\ReassignTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Actions\Tickets\SubmitTicketForReview;
use App\Actions\Tickets\TicketWorkflowActions;
use App\Enums\PermissionKey;
use App\Enums\TestCaseStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class TicketDetail extends Component
{
    public Project $project;

    public Ticket $ticket;

    // Action inputs
    public string $actionComment = '';

    public string $reviewComment = '';

    public string $resolutionNote = '';

    public string $fixBuildVersion = '';

    public string $assigneeId = '';

    public string $assignReason = '';

    public string $reverifyTesterId = '';

    public string $reverifyReason = '';

    public string $commentBody = '';

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(Project $project, Ticket $ticket): void
    {
        abort_unless((int) $ticket->project_id === (int) $project->getKey(), 404);
        $this->authorize('view', $ticket);

        $this->project = $project;
        $this->ticket = $ticket;
    }

    public function pick(PickTicket $action): void
    {
        $this->resetMessages();
        $this->authorize('pick', $this->ticket);
        $this->runAction(fn (User $actor) => $action->handle($actor, $this->ticket), 'Ticket picked and assigned to you.');
    }

    public function markValid(TicketWorkflowActions $action): void
    {
        $this->resetMessages();
        $this->authorize('markValid', $this->ticket);
        $this->runAction(fn (User $actor) => $action->markValid($actor, $this->ticket, $this->actionComment), 'Ticket marked valid and moved to In Progress.');
        $this->actionComment = '';
    }

    public function markInvalid(TicketWorkflowActions $action): void
    {
        $this->resetMessages();
        $this->authorize('markInvalid', $this->ticket);
        $this->runAction(fn (User $actor) => $action->markInvalid($actor, $this->ticket, $this->actionComment), 'Ticket marked invalid and sent for QA review.');
        $this->actionComment = '';
    }

    public function acceptInvalid(TicketWorkflowActions $action): void
    {
        $this->resetMessages();
        $this->authorize('acceptInvalid', $this->ticket);
        $this->runAction(fn (User $actor) => $action->acceptInvalid($actor, $this->ticket, $this->actionComment), 'Ticket closed as invalid.');
        $this->actionComment = '';
    }

    public function sendBackInvalid(TicketWorkflowActions $action): void
    {
        $this->resetMessages();
        $this->authorize('sendBackInvalid', $this->ticket);
        $this->runAction(fn (User $actor) => $action->sendBackInvalid($actor, $this->ticket, $this->actionComment), 'Ticket sent back to developer.');
        $this->actionComment = '';
    }

    public function resolveTicket(TicketWorkflowActions $action): void
    {
        $this->resetMessages();
        $this->authorize('resolve', $this->ticket);
        $this->runAction(
            fn (User $actor) => $action->resolve($actor, $this->ticket, $this->resolutionNote, $this->fixBuildVersion),
            'Ticket resolved and queued for QA reverification.',
        );
        $this->resolutionNote = '';
        $this->fixBuildVersion = '';
    }

    public function resume(TicketWorkflowActions $action): void
    {
        $this->resetMessages();
        $this->authorize('resume', $this->ticket);
        $this->runAction(fn (User $actor) => $action->resumeReopened($actor, $this->ticket, $this->actionComment), 'Ticket moved back to In Progress.');
        $this->actionComment = '';
    }

    public function reverifyPass(TicketWorkflowActions $action): void
    {
        $this->resetMessages();
        $this->authorize('reverify', $this->ticket);
        $this->runAction(fn (User $actor) => $action->submitReverification($actor, $this->ticket, true, $this->actionComment), 'Reverification passed. Ticket closed.');
        $this->actionComment = '';
    }

    public function reverifyFail(TicketWorkflowActions $action): void
    {
        $this->resetMessages();
        $this->authorize('reverify', $this->ticket);
        $this->runAction(fn (User $actor) => $action->submitReverification($actor, $this->ticket, false, $this->actionComment), 'Reverification failed. Ticket reopened.');
        $this->actionComment = '';
    }

    public function reviewTicketDecision(string $decision, ReviewTicket $action): void
    {
        $this->resetMessages();
        $this->authorize('reviewTicket', $this->ticket);
        $this->runAction(
            fn (User $actor) => $action->handle($actor, $this->ticket, $decision, $this->reviewComment),
            'Ticket review decision recorded.',
        );
        $this->reviewComment = '';
    }

    public function resubmitForReview(SubmitTicketForReview $action): void
    {
        $this->resetMessages();
        $this->authorize('resubmitForReview', $this->ticket);
        $this->runAction(
            fn (User $actor) => $action->handle($actor, $this->ticket, $this->reviewComment),
            'Ticket resubmitted for QA Manager review.',
        );
        $this->reviewComment = '';
    }

    public function reopenClosed(TicketWorkflowActions $action): void
    {
        $this->resetMessages();
        $this->authorize('reopenClosed', $this->ticket);
        $this->runAction(fn (User $actor) => $action->reopenClosed($actor, $this->ticket, $this->actionComment), 'Ticket reopened.');
        $this->actionComment = '';
    }

    public function closeCompleted(CompleteTicketTesting $action): void
    {
        $this->resetMessages();
        $this->authorize('closeCompleted', $this->ticket);
        $this->runAction(fn (User $actor) => $action->handle($actor, $this->ticket, $this->actionComment), 'All test cases verified. Ticket closed.');
        $this->actionComment = '';
    }

    public function reassign(ReassignTicket $action): void
    {
        $this->resetMessages();
        $this->authorize('assign', $this->ticket);

        $target = $this->assigneeId !== '' ? User::query()->findOrFail((int) $this->assigneeId) : null;
        $label = $target !== null ? "QA Tester assigned to {$target->name}." : 'QA Tester unassigned.';
        $this->runAction(fn (User $actor) => $action->handle($actor, $this->ticket, $target, $this->assignReason), $label);
        $this->assigneeId = '';
        $this->assignReason = '';
    }

    public function unassignTester(ReassignTicket $action): void
    {
        $this->resetMessages();
        $this->authorize('assign', $this->ticket);
        $this->runAction(fn (User $actor) => $action->handle($actor, $this->ticket, null, $this->assignReason), 'QA Tester unassigned.');
        $this->assigneeId = '';
        $this->assignReason = '';
    }

    public function reassignReverification(TicketWorkflowActions $action): void
    {
        $this->resetMessages();
        $this->authorize('reassignReverification', $this->ticket);

        if ($this->reverifyTesterId === '') {
            $this->errorMessage = 'Select an active QA member in this project.';

            return;
        }

        $target = User::query()->findOrFail((int) $this->reverifyTesterId);
        $this->runAction(
            fn (User $actor) => $action->reassignReverification($actor, $this->ticket, $target, $this->reverifyReason),
            "Reverification reassigned to {$target->name}.",
        );
        $this->reverifyTesterId = '';
        $this->reverifyReason = '';
    }

    public function postComment(AddTicketComment $action): void
    {
        $this->resetMessages();
        $this->authorize('comment', $this->ticket);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $action->handle($actor, $this->ticket, $this->commentBody);
            $this->commentBody = '';
            $this->feedbackMessage = 'Comment posted.';
        } catch (ValidationException $e) {
            $this->addError('commentBody', collect($e->errors())->flatten()->first());
        }
    }

    public function render(PermissionScopeService $scopeService): View
    {
        $this->ticket = Ticket::query()
            ->with([
                'project',
                'module',
                'severity',
                'priority',
                'environment',
                'raiser',
                'assignee',
                'reverifier',
                'statusHistory.actor',
                'assignments.toUser',
                'assignments.fromUser',
                'assignments.assigner',
                'validations.developer',
                'reverifications.assignedTester',
                'reverifications.originalTester',
                'reverifications.reassignedBy',
                'reverifications.decidedBy',
                'comments.author',
                'approvals.actor',
                'testCases.priority',
                'testCases.assignedTester',
                'testCases.latestExecution',
            ])
            ->where('project_id', $this->project->getKey())
            ->whereKey($this->ticket->getKey())
            ->firstOrFail();

        $this->authorize('view', $this->ticket);

        $testCases = $this->ticket->testCases;
        $acceptedCount = $testCases->where('status', TestCaseStatus::ACCEPTED)->count();
        $totalCases = $testCases->count();

        $activeMembers = $this->project->members()
            ->with('user')
            ->where('status', ProjectMember::STATUS_ACTIVE)
            ->get()
            ->pluck('user')
            ->filter(static fn (?User $u): bool => $u !== null && $u->is_active)
            ->values();

        $qaReverifiers = $activeMembers->filter(
            fn (User $member): bool => $scopeService->hasActiveProjectPermission($member, $this->project, PermissionKey::TICKET_REVERIFY)
        )->values();

        $eligibleTesters = $activeMembers->filter(
            fn (User $member): bool => $scopeService->hasActiveProjectPermission($member, $this->project, PermissionKey::TEST_EXECUTION_CREATE)
        )->values();

        return view('livewire.tickets.ticket-detail', [
            'activeMembers' => $activeMembers,
            'qaReverifiers' => $qaReverifiers,
            'eligibleTesters' => $eligibleTesters,
            'testCases' => $testCases,
            'testingStats' => [
                'total' => $totalCases,
                'accepted' => $acceptedCount,
                'failed' => $testCases->where('status', TestCaseStatus::FAILED)->count(),
                'blocked' => $testCases->where('status', TestCaseStatus::BLOCKED)->count(),
                'pendingReview' => $testCases->where('status', TestCaseStatus::PASSED)->count(),
                'allAccepted' => $totalCases > 0 && $acceptedCount === $totalCases,
            ],
        ]);
    }

    private function runAction(callable $callback, string $successMessage): void
    {
        /** @var User $actor */
        $actor = Auth::user();

        try {
            $this->ticket = $callback($actor);
            $this->feedbackMessage = $successMessage;
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    private function resetMessages(): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->resetErrorBag();
    }
}

<?php

namespace App\Livewire\Releases;

use App\Actions\Releases\ManageRelease;
use App\Enums\ReleaseStatus;
use App\Models\Project;
use App\Models\Release;
use App\Models\Ticket;
use App\Services\Releases\ReleaseReadinessService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ReleaseDetail extends Component
{
    public Project $project;

    public Release $release;

    public string $transitionComment = '';

    public string $attachTicketId = '';

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(Project $project, Release $release): void
    {
        abort_unless((int) $release->project_id === (int) $project->getKey(), 404);
        $this->authorize('view', $release);

        $this->project = $project;
        $this->release = $release;
    }

    public function transitionStatus(string $nextStatus, ManageRelease $action): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;

        $target = ReleaseStatus::tryFrom($nextStatus);
        if ($target === null) {
            $this->errorMessage = 'Invalid release status.';

            return;
        }

        $permission = $target === ReleaseStatus::RELEASED ? 'publish' : 'update';
        $this->authorize($permission, $this->release);

        try {
            $this->release = $action->transitionStatus(Auth::user(), $this->release, $target, $this->transitionComment);
            $this->transitionComment = '';
            $this->feedbackMessage = "Release moved to {$this->release->status->label()}.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function attachTicket(ManageRelease $action): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->authorize('manageTickets', $this->release);

        if ($this->attachTicketId === '') {
            $this->errorMessage = 'Select a project ticket to associate.';

            return;
        }

        $ticket = Ticket::query()->findOrFail((int) $this->attachTicketId);

        try {
            $action->attachTicket(Auth::user(), $this->release, $ticket);
            $this->attachTicketId = '';
            $this->feedbackMessage = "Associated {$ticket->code} with release {$this->release->version}.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function detachTicket(int $ticketId, ManageRelease $action): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->authorize('manageTickets', $this->release);

        $ticket = Ticket::query()->where('project_id', $this->project->getKey())->whereKey($ticketId)->firstOrFail();

        try {
            $action->detachTicket(Auth::user(), $this->release, $ticket);
            $this->feedbackMessage = "Detached {$ticket->code} from release {$this->release->version}.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function render(ReleaseReadinessService $readinessService): View
    {
        $this->release = Release::query()
            ->with([
                'project',
                'creator',
                'publisher',
                'tickets.severity',
                'tickets.priority',
                'tickets.assignee',
                'statusHistory.actor',
            ])
            ->where('project_id', $this->project->getKey())
            ->whereKey($this->release->getKey())
            ->firstOrFail();

        $this->authorize('view', $this->release);

        $attachedIds = $this->release->tickets->pluck('id')->all();
        $availableTickets = Ticket::query()
            ->where('project_id', $this->project->getKey())
            ->when($attachedIds !== [], fn ($q) => $q->whereNotIn('id', $attachedIds))
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'code', 'title', 'status']);

        return view('livewire.releases.release-detail', [
            'readiness' => $readinessService->calculate($this->release),
            'availableTickets' => $availableTickets,
            'transitions' => $this->release->status->allowedTransitions(),
        ]);
    }
}

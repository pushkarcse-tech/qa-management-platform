<?php

namespace App\Livewire\Approvals;

use App\Actions\Tickets\ReviewTicket;
use App\Enums\PermissionKey;
use App\Enums\TicketReviewStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class ApprovalInbox extends Component
{
    use WithPagination;

    public string $search = '';

    public string $projectFilter = '';

    public string $reviewStatusFilter = 'pending_review';

    public string $decisionComment = '';

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingProjectFilter(): void
    {
        $this->resetPage();
    }

    public function updatingReviewStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'projectFilter']);
        $this->reviewStatusFilter = 'pending_review';
        $this->resetPage();
    }

    public function decide(int $ticketId, string $decision, ReviewTicket $action): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;

        $ticket = Ticket::query()->with('project')->findOrFail($ticketId);
        $this->authorize('reviewTicket', $ticket);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $updated = $action->handle($actor, $ticket, $decision, $this->decisionComment);
            $this->decisionComment = '';
            $this->feedbackMessage = "Ticket {$updated->code} marked {$updated->review_status->label()}.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function render(PermissionScopeService $scopeService): View
    {
        /** @var User $actor */
        $actor = Auth::user();

        $memberProjects = Project::query()
            ->active()
            ->whereHas('members', fn ($q) => $q
                ->where('user_id', $actor->getKey())
                ->where('status', ProjectMember::STATUS_ACTIVE))
            ->orderBy('name')
            ->get();

        $approverProjects = $memberProjects->filter(
            fn (Project $p): bool => $scopeService->hasActiveProjectPermission($actor, $p, PermissionKey::TICKET_APPROVE)
        )->values();

        $projectIds = $approverProjects->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        abort_if($projectIds === [], 403, 'You do not have ticket approval permission in any active project.');

        $query = Ticket::query()
            ->with(['project', 'severity', 'priority', 'raiser'])
            ->whereIn('project_id', $projectIds)
            ->orderBy('raised_at');

        if ($this->projectFilter !== '' && in_array((int) $this->projectFilter, $projectIds, true)) {
            $query->where('project_id', (int) $this->projectFilter);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('code', 'like', $term)
                    ->orWhere('title', 'like', $term);
            });
        }

        if ($this->reviewStatusFilter !== 'all') {
            $query->where('review_status', $this->reviewStatusFilter);
        }

        return view('livewire.approvals.approval-inbox', [
            'tickets' => $query->paginate(20),
            'projects' => $approverProjects,
            'reviewStatuses' => TicketReviewStatus::cases(),
            'actorId' => (int) $actor->getKey(),
            'hasActiveFilters' => $this->search !== '' || $this->projectFilter !== '' || $this->reviewStatusFilter !== 'pending_review',
        ]);
    }
}

<?php

namespace App\Livewire\Tickets;

use App\Enums\PermissionKey;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class TicketIndex extends Component
{
    use WithPagination;

    public ?Project $project = null;

    public string $search = '';

    public string $statusFilter = '';

    public string $severityFilter = '';

    public string $assigneeFilter = '';

    public function mount(?Project $project = null): void
    {
        $this->project = $project;

        if ($this->project !== null) {
            $this->authorize('viewAny', [Ticket::class, $this->project]);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSeverityFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAssigneeFilter(): void
    {
        $this->resetPage();
    }

    public function render(PermissionScopeService $scopeService): View
    {
        /** @var User $actor */
        $actor = Auth::user();

        if ($this->project !== null) {
            $this->authorize('viewAny', [Ticket::class, $this->project]);
            $authorizedProjectIds = [(int) $this->project->getKey()];
            $canCreate = ! $this->project->isArchived()
                && $scopeService->hasActiveProjectPermission($actor, $this->project, PermissionKey::TICKET_CREATE);
        } else {
            $memberProjects = Project::query()
                ->whereHas('members', fn ($sub) => $sub
                    ->where('user_id', $actor->getKey())
                    ->where('status', ProjectMember::STATUS_ACTIVE))
                ->get();

            $authorizedProjectIds = $memberProjects
                ->filter(fn (Project $p): bool => $scopeService->hasActiveProjectPermission($actor, $p, PermissionKey::TICKET_VIEW))
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();

            $canCreate = false;
        }

        $query = Ticket::query()
            ->with(['project', 'severity', 'priority', 'assignee', 'raiser'])
            ->whereIn('project_id', $authorizedProjectIds === [] ? [-1] : $authorizedProjectIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('code', 'like', $term)
                    ->orWhere('title', 'like', $term);
            });
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->severityFilter !== '' && $this->project !== null) {
            $query->where('severity_id', (int) $this->severityFilter);
        }

        if ($this->assigneeFilter === 'unassigned') {
            $query->whereNull('current_assignee_id');
        } elseif ($this->assigneeFilter === 'me') {
            $query->where('current_assignee_id', $actor->getKey());
        }

        return view('livewire.tickets.ticket-index', [
            'tickets' => $query->paginate(20),
            'statuses' => TicketStatus::cases(),
            'severities' => $this->project ? $this->project->severities()->where('is_active', true)->get() : collect(),
            'canCreate' => $canCreate,
            'hasAuthorizedProjects' => $authorizedProjectIds !== [],
        ]);
    }
}

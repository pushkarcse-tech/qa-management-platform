<?php

namespace App\Livewire\Tickets;

use App\Enums\PermissionKey;
use App\Enums\TicketReviewStatus;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TicketIndex extends Component
{
    use WithPagination;

    public ?Project $project = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    #[Url(as: 'review', except: '')]
    public string $reviewStatusFilter = '';

    #[Url(as: 'severity', except: '')]
    public string $severityFilter = '';

    #[Url(as: 'assignee', except: '')]
    public string $assigneeFilter = '';

    #[Url(as: 'sort', except: 'updated_desc')]
    public string $sort = 'updated_desc';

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

    public function updatingReviewStatusFilter(): void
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

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'reviewStatusFilter', 'severityFilter', 'assigneeFilter']);
        $this->sort = 'updated_desc';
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
            ->whereIn('project_id', $authorizedProjectIds === [] ? [-1] : $authorizedProjectIds);

        // Strict allowlisted sorting
        match ($this->sort) {
            'created_desc' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'created_asc' => $query->orderBy('created_at')->orderBy('id'),
            'code_asc' => $query->orderBy('code'),
            'code_desc' => $query->orderByDesc('code'),
            'status_asc' => $query->orderBy('status')->orderByDesc('updated_at'),
            default => $query->orderByDesc('updated_at')->orderByDesc('id'),
        };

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

        if ($this->reviewStatusFilter !== '') {
            $query->where('review_status', $this->reviewStatusFilter);
        }

        if ($this->severityFilter !== '' && $this->project !== null) {
            $query->where('severity_id', (int) $this->severityFilter);
        }

        if ($this->assigneeFilter === 'unassigned') {
            $query->whereNull('current_assignee_id');
        } elseif ($this->assigneeFilter === 'me') {
            $query->where('current_assignee_id', $actor->getKey());
        }

        $hasActiveFilters = $this->search !== ''
            || $this->statusFilter !== ''
            || $this->reviewStatusFilter !== ''
            || $this->severityFilter !== ''
            || $this->assigneeFilter !== ''
            || $this->sort !== 'updated_desc';

        return view('livewire.tickets.ticket-index', [
            'tickets' => $query->paginate(20),
            'statuses' => TicketStatus::cases(),
            'reviewStatuses' => TicketReviewStatus::cases(),
            'severities' => $this->project ? $this->project->severities()->where('is_active', true)->get() : collect(),
            'canCreate' => $canCreate,
            'hasAuthorizedProjects' => $authorizedProjectIds !== [],
            'hasActiveFilters' => $hasActiveFilters,
        ]);
    }
}

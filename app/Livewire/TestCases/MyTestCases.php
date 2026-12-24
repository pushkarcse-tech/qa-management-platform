<?php

namespace App\Livewire\TestCases;

use App\Enums\PermissionKey;
use App\Enums\TestCaseStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\TestCase;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class MyTestCases extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter']);
        $this->resetPage();
    }

    public function render(PermissionScopeService $scopeService): View
    {
        /** @var User $actor */
        $actor = Auth::user();

        $memberProjects = Project::query()
            ->whereHas('members', fn ($q) => $q
                ->where('user_id', $actor->getKey())
                ->where('status', ProjectMember::STATUS_ACTIVE))
            ->get();

        $authorizedProjectIds = $memberProjects
            ->filter(fn (Project $p): bool => $scopeService->hasActiveProjectPermission($actor, $p, PermissionKey::TEST_CASE_VIEW))
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $query = TestCase::query()
            ->with(['project', 'ticket', 'priority', 'latestExecution'])
            ->whereIn('project_id', $authorizedProjectIds === [] ? [-1] : $authorizedProjectIds)
            ->where('assigned_tester_id', $actor->getKey())
            ->orderByDesc('updated_at');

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

        return view('livewire.test-cases.my-test-cases', [
            'testCases' => $query->paginate(20),
            'statuses' => TestCaseStatus::cases(),
            'hasActiveFilters' => $this->search !== '' || $this->statusFilter !== '',
        ]);
    }
}

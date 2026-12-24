<?php

namespace App\Livewire\Releases;

use App\Enums\ReleaseStatus;
use App\Models\Project;
use App\Models\Release;
use App\Services\Releases\ReleaseReadinessService;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class ReleaseIndex extends Component
{
    use WithPagination;

    public Project $project;

    public string $statusFilter = '';

    public string $search = '';

    public function mount(Project $project): void
    {
        $this->authorize('viewAny', [Release::class, $project]);
        $this->project = $project;
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(ReleaseReadinessService $readinessService): View
    {
        $this->authorize('viewAny', [Release::class, $this->project]);

        $query = Release::query()
            ->withCount('tickets')
            ->where('project_id', $this->project->getKey())
            ->orderByDesc('planned_release_date')
            ->orderByDesc('id');

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', $term)->orWhere('version', 'like', $term);
            });
        }

        $releases = $query->paginate(15);
        $readinessMap = [];
        foreach ($releases->items() as $rel) {
            $readinessMap[$rel->id] = $readinessService->calculate($rel);
        }

        return view('livewire.releases.release-index', [
            'releases' => $releases,
            'readinessMap' => $readinessMap,
            'statuses' => ReleaseStatus::cases(),
        ]);
    }
}

<?php

namespace App\Livewire\Analytics;

use App\Models\ProjectMember;
use App\Models\Release;
use App\Models\User;
use App\Services\Analytics\QaAnalyticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AnalyticsDashboard extends Component
{
    public string $projectFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $severityFilter = '';

    public string $priorityFilter = '';

    public string $releaseFilter = '';

    public string $testerFilter = '';

    public function updatedProjectFilter(): void
    {
        $this->severityFilter = '';
        $this->priorityFilter = '';
        $this->releaseFilter = '';
    }

    public function resetFilters(): void
    {
        $this->reset(['projectFilter', 'dateFrom', 'dateTo', 'severityFilter', 'priorityFilter', 'releaseFilter', 'testerFilter']);
    }

    public function render(QaAnalyticsService $analytics): View
    {
        /** @var User $actor */
        $actor = Auth::user();
        $scopes = $analytics->authorizedScopes($actor);

        $managerProjects = $scopes['managerProjects'];
        $testerProjects = $scopes['testerProjects'];

        abort_if($managerProjects->isEmpty() && $testerProjects->isEmpty(), 403, 'You do not have analytics access in any project.');

        $isManager = $managerProjects->isNotEmpty();

        $allowedManagerIds = $managerProjects->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $selectedProjectIds = $allowedManagerIds;
        $selectedProject = null;

        if ($this->projectFilter !== '' && in_array((int) $this->projectFilter, $allowedManagerIds, true)) {
            $selectedProjectIds = [(int) $this->projectFilter];
            $selectedProject = $managerProjects->firstWhere('id', (int) $this->projectFilter);
        }

        $managerMetrics = $isManager ? $analytics->managerMetrics($selectedProjectIds, [
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'severity_id' => $this->severityFilter,
            'priority_id' => $this->priorityFilter,
            'release_id' => $this->releaseFilter,
            'tester_id' => $this->testerFilter,
        ]) : null;

        $testerIds = $testerProjects->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $testerMetrics = $testerProjects->isNotEmpty()
            ? $analytics->testerMetrics($actor, $testerIds)
            : null;

        $canExport = $isManager && array_intersect($selectedProjectIds, $scopes['exportProjectIds']) !== [];

        $testers = $isManager
            ? User::query()
                ->whereHas('projectMemberships', fn ($q) => $q
                    ->whereIn('project_id', $selectedProjectIds)
                    ->where('status', ProjectMember::STATUS_ACTIVE))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $releases = ($isManager && $selectedProject !== null)
            ? Release::query()->where('project_id', $selectedProject->getKey())->orderByDesc('id')->get(['id', 'version', 'name'])
            : collect();

        return view('livewire.analytics.analytics-dashboard', [
            'isManager' => $isManager,
            'managerProjects' => $managerProjects,
            'selectedProject' => $selectedProject,
            'managerMetrics' => $managerMetrics,
            'testerMetrics' => $testerMetrics,
            'canExport' => $canExport,
            'severities' => $selectedProject ? $selectedProject->severities()->where('is_active', true)->get() : collect(),
            'priorities' => $selectedProject ? $selectedProject->priorities()->where('is_active', true)->get() : collect(),
            'releases' => $releases,
            'testers' => $testers,
            'exportProjectParam' => $selectedProject?->id ?? '',
        ]);
    }
}

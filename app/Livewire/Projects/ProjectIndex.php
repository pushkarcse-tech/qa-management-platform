<?php

namespace App\Livewire\Projects;

use App\Actions\Projects\ArchiveProject;
use App\Actions\Projects\RestoreProject;
use App\Enums\PermissionKey;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'active';

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Project::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function archive(int $projectId, ArchiveProject $action): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;

        $project = Project::query()->findOrFail($projectId);
        $this->authorize('archive', $project);

        /** @var User $actor */
        $actor = Auth::user();
        $action->handle($actor, $project);

        $this->feedbackMessage = "Project {$project->code} has been archived.";
    }

    public function restore(int $projectId, RestoreProject $action): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;

        $project = Project::query()->findOrFail($projectId);
        $this->authorize('archive', $project);

        /** @var User $actor */
        $actor = Auth::user();
        $action->handle($actor, $project);

        $this->feedbackMessage = "Project {$project->code} has been restored.";
    }

    public function render(PermissionScopeService $scopeService): View
    {
        $this->authorize('viewAny', Project::class);

        /** @var User $actor */
        $actor = Auth::user();

        $canCreate = $scopeService->hasGlobalPermission($actor, PermissionKey::PROJECT_CREATE);
        $canManageMembersGlobally = $scopeService->hasGlobalPermission($actor, PermissionKey::PROJECT_MEMBER_MANAGE);
        $canArchiveGlobally = $scopeService->hasGlobalPermission($actor, PermissionKey::PROJECT_ARCHIVE);

        // Admins holding global project admin permissions see metadata-only rows for projects they are not members of (D-05).
        $seesMetadataDirectory = $canCreate || $canManageMembersGlobally || $canArchiveGlobally;

        $query = Project::query()
            ->withCount('activeMembers')
            ->orderBy('name');

        if (! $seesMetadataDirectory) {
            $query->whereHas('members', fn ($sub) => $sub
                ->where('user_id', $actor->getKey())
                ->where('status', ProjectMember::STATUS_ACTIVE));
        }

        if ($this->statusFilter === ProjectStatus::ACTIVE->value) {
            $query->where('status', ProjectStatus::ACTIVE->value);
        } elseif ($this->statusFilter === ProjectStatus::ARCHIVED->value) {
            $query->where('status', ProjectStatus::ARCHIVED->value);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term);
            });
        }

        $projects = $query->paginate(15);

        $accessMap = [];
        foreach ($projects as $project) {
            $accessMap[$project->getKey()] = [
                'canView' => $scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::PROJECT_VIEW),
                'canUpdate' => ! $project->isArchived() && $scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::PROJECT_UPDATE),
                'canManageMembers' => $canManageMembersGlobally,
                'canArchive' => $canArchiveGlobally,
                'isMember' => $project->hasActiveMember($actor),
            ];
        }

        return view('livewire.projects.project-index', [
            'projects' => $projects,
            'accessMap' => $accessMap,
            'canCreate' => $canCreate,
        ]);
    }
}

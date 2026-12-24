<?php

namespace App\Livewire\Projects;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\RemoveProjectMember;
use App\Actions\Projects\UpdateProjectMemberRoles;
use App\Enums\DefaultRole;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class ProjectMembersManager extends Component
{
    public Project $project;

    public string $selectedUserId = '';

    /** @var list<int|string> */
    public array $selectedRoleIds = [];

    public ?int $editingMemberId = null;

    public string $editingMemberName = '';

    /** @var list<int|string> */
    public array $editingRoleIds = [];

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(Project $project): void
    {
        $this->authorize('manageMembers', $project);
        $this->project = $project;
    }

    public function addMember(AddProjectMember $action): void
    {
        $this->resetMessages();
        $this->authorize('manageMembers', $this->project);

        $validated = $this->validate([
            'selectedUserId' => ['required', 'integer', 'exists:users,id'],
            'selectedRoleIds' => ['required', 'array', 'min:1'],
            'selectedRoleIds.*' => ['integer'],
        ], [
            'selectedUserId.required' => __('Select an active user to add.'),
            'selectedRoleIds.required' => __('Select at least one project role.'),
            'selectedRoleIds.min' => __('Select at least one project role.'),
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $target = User::query()->findOrFail((int) $validated['selectedUserId']);

        try {
            $action->handle(
                actor: $actor,
                project: $this->project,
                target: $target,
                projectRoleIds: array_map('intval', $validated['selectedRoleIds']),
            );

            $this->selectedUserId = '';
            $this->selectedRoleIds = [];
            $this->feedbackMessage = "{$target->name} was added to {$this->project->code}.";
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $mapped = $field === 'user_id' ? 'selectedUserId' : 'selectedRoleIds';
                $this->addError($mapped, $messages[0]);
            }
        }
    }

    public function openEditModal(int $memberId, PermissionScopeService $scopeService): void
    {
        $this->resetMessages();
        $this->authorize('manageMembers', $this->project);

        $member = ProjectMember::query()
            ->with('user')
            ->where('project_id', $this->project->getKey())
            ->whereKey($memberId)
            ->firstOrFail();

        if (! $member->isActive() || ! $member->user) {
            $this->errorMessage = 'Only active project members can be edited.';

            return;
        }

        $this->editingMemberId = $member->getKey();
        $this->editingMemberName = $member->user->name;
        $this->editingRoleIds = $scopeService
            ->projectRolesFor($member->user, (int) $this->project->getKey())
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function closeEditModal(): void
    {
        $this->editingMemberId = null;
        $this->editingMemberName = '';
        $this->editingRoleIds = [];
    }

    public function saveMemberRoles(UpdateProjectMemberRoles $action): void
    {
        $this->resetMessages();
        $this->authorize('manageMembers', $this->project);

        if ($this->editingMemberId === null) {
            return;
        }

        $member = ProjectMember::query()
            ->where('project_id', $this->project->getKey())
            ->whereKey($this->editingMemberId)
            ->firstOrFail();

        $validated = $this->validate([
            'editingRoleIds' => ['required', 'array', 'min:1'],
            'editingRoleIds.*' => ['integer'],
        ], [
            'editingRoleIds.min' => __('Select at least one project role.'),
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $action->handle(
                actor: $actor,
                project: $this->project,
                member: $member,
                projectRoleIds: array_map('intval', $validated['editingRoleIds']),
            );
            $this->feedbackMessage = "Project roles updated for {$this->editingMemberName}.";
            $this->closeEditModal();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function removeMember(int $memberId, RemoveProjectMember $action): void
    {
        $this->resetMessages();
        $this->authorize('manageMembers', $this->project);

        $member = ProjectMember::query()
            ->with('user')
            ->where('project_id', $this->project->getKey())
            ->whereKey($memberId)
            ->firstOrFail();

        /** @var User $actor */
        $actor = Auth::user();
        $name = $member->user?->name ?? 'User';

        $action->handle($actor, $this->project, $member);
        $this->feedbackMessage = "{$name} was removed and immediately lost access to {$this->project->code}.";
    }

    public function render(PermissionScopeService $scopeService): View
    {
        $this->authorize('manageMembers', $this->project);

        $activeMembers = $this->project->members()
            ->with('user')
            ->where('status', ProjectMember::STATUS_ACTIVE)
            ->orderBy('joined_at')
            ->get();

        $removedMembers = $this->project->members()
            ->with(['user', 'removedBy'])
            ->where('status', ProjectMember::STATUS_REMOVED)
            ->orderByDesc('removed_at')
            ->limit(20)
            ->get();

        $roleMap = [];
        foreach ($activeMembers as $member) {
            if ($member->user) {
                $roleMap[$member->getKey()] = $scopeService
                    ->projectRolesFor($member->user, (int) $this->project->getKey())
                    ->pluck('name')
                    ->all();
            }
        }

        $activeMemberUserIds = $activeMembers->pluck('user_id')->all();

        $availableUsers = User::query()
            ->where('is_active', true)
            ->whereNotIn('id', $activeMemberUserIds)
            ->orderBy('name')
            ->get();

        $projectRoles = Role::query()
            ->where('guard_name', 'web')
            ->whereNull('project_id')
            ->whereNotIn('name', DefaultRole::LEGACY_ROLES)
            ->orderBy('name')
            ->get();

        return view('livewire.projects.project-members-manager', [
            'activeMembers' => $activeMembers,
            'removedMembers' => $removedMembers,
            'roleMap' => $roleMap,
            'availableUsers' => $availableUsers,
            'projectRoles' => $projectRoles,
            'canViewProjectContent' => Auth::user()?->can('view', $this->project) ?? false,
        ]);
    }

    private function resetMessages(): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->resetErrorBag();
    }
}

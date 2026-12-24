<?php

namespace App\Livewire\Admin;

use App\Actions\Users\AssignGlobalRoles;
use App\Actions\Users\DeactivateUser;
use App\Actions\Users\InviteUser;
use App\Actions\Users\ReactivateUser;
use App\Actions\Users\RevokeInvitation;
use App\Enums\PermissionKey;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\Authorization\PermissionScopeService;
use App\Support\Permission\ProjectScopeResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class UserManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    // Invitation form state
    public string $inviteEmail = '';

    /** @var list<int|string> */
    public array $inviteRoleIds = [];

    // Role assignment modal state
    public ?int $editingUserId = null;

    public string $editingUserName = '';

    /** @var list<int|string> */
    public array $editingRoleIds = [];

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage('usersPage');
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage('usersPage');
    }

    public function invite(InviteUser $action): void
    {
        $this->resetMessages();
        $this->authorize('create', UserInvitation::class);

        $validated = $this->validate([
            'inviteEmail' => ['required', 'string', 'email', 'max:255'],
            'inviteRoleIds' => ['array'],
            'inviteRoleIds.*' => ['integer'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $invitation = $action->handle(
                inviter: $actor,
                email: $validated['inviteEmail'],
                globalRoleIds: array_map('intval', $validated['inviteRoleIds'] ?? []),
            );

            $this->inviteEmail = '';
            $this->inviteRoleIds = [];
            $this->feedbackMessage = "Invitation sent to {$invitation->email}. It expires in 72 hours.";
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $mapped = $field === 'email' ? 'inviteEmail' : 'inviteRoleIds';
                $this->addError($mapped, $messages[0]);
            }
        }
    }

    public function revokeInvitation(int $invitationId, RevokeInvitation $action): void
    {
        $this->resetMessages();
        $invitation = UserInvitation::query()->findOrFail($invitationId);
        $this->authorize('revoke', $invitation);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $action->handle($actor, $invitation);
            $this->feedbackMessage = "Invitation for {$invitation->email} was revoked.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function deactivate(int $userId, DeactivateUser $action): void
    {
        $this->resetMessages();
        $target = User::query()->findOrFail($userId);
        $this->authorize('deactivate', $target);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $action->handle($actor, $target);
            $this->feedbackMessage = "{$target->name} has been deactivated and signed out.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function reactivate(int $userId, ReactivateUser $action): void
    {
        $this->resetMessages();
        $target = User::query()->findOrFail($userId);
        $this->authorize('reactivate', $target);

        /** @var User $actor */
        $actor = Auth::user();
        $action->handle($actor, $target);
        $this->feedbackMessage = "{$target->name} has been reactivated.";
    }

    public function openRoleModal(int $userId, PermissionScopeService $scopeService): void
    {
        $this->resetMessages();
        $target = User::query()->findOrFail($userId);
        $this->authorize('assignGlobalRoles', $target);

        $this->editingUserId = $target->getKey();
        $this->editingUserName = $target->name;
        $this->editingRoleIds = $scopeService->globalRolesFor($target)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function closeRoleModal(): void
    {
        $this->editingUserId = null;
        $this->editingUserName = '';
        $this->editingRoleIds = [];
    }

    public function saveGlobalRoles(AssignGlobalRoles $action): void
    {
        $this->resetMessages();

        if ($this->editingUserId === null) {
            return;
        }

        $target = User::query()->findOrFail($this->editingUserId);
        $this->authorize('assignGlobalRoles', $target);

        $validated = $this->validate([
            'editingRoleIds' => ['array'],
            'editingRoleIds.*' => ['integer'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $action->handle(
                actor: $actor,
                target: $target,
                globalRoleIds: array_map('intval', $validated['editingRoleIds'] ?? []),
            );
            $this->feedbackMessage = "Global roles updated for {$target->name}.";
            $this->closeRoleModal();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function render(PermissionScopeService $scopeService): View
    {
        $this->authorize('viewAny', User::class);

        /** @var User $actor */
        $actor = Auth::user();

        $usersQuery = User::query()->orderBy('name');

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $usersQuery->where(function ($query) use ($term): void {
                $query->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if ($this->statusFilter === 'active') {
            $usersQuery->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $usersQuery->where('is_active', false);
        }

        $users = $usersQuery->paginate(15, ['*'], 'usersPage');

        $globalRoleMap = [];
        foreach ($users as $listedUser) {
            $globalRoleMap[$listedUser->getKey()] = $scopeService->globalRolesFor($listedUser)->pluck('name')->all();
        }

        $globalRoles = Role::query()
            ->where('guard_name', 'web')
            ->where('project_id', ProjectScopeResolver::GLOBAL_SCOPE_ID)
            ->orderBy('name')
            ->get();

        $canInvite = $scopeService->hasGlobalPermission($actor, PermissionKey::USER_INVITE);
        $canManageRoles = $scopeService->hasGlobalPermission($actor, PermissionKey::ROLE_MANAGE);
        $canDeactivate = $scopeService->hasGlobalPermission($actor, PermissionKey::USER_DEACTIVATE)
            || $scopeService->hasGlobalPermission($actor, PermissionKey::USER_MANAGE);

        $invitations = ($canInvite || $scopeService->hasGlobalPermission($actor, PermissionKey::USER_MANAGE))
            ? UserInvitation::query()->with('inviter')->latest()->limit(20)->get()
            : collect();

        return view('livewire.admin.user-manager', [
            'users' => $users,
            'globalRoleMap' => $globalRoleMap,
            'globalRoles' => $globalRoles,
            'invitations' => $invitations,
            'canInvite' => $canInvite,
            'canManageRoles' => $canManageRoles,
            'canDeactivate' => $canDeactivate,
            'actorId' => $actor->getKey(),
        ]);
    }

    private function resetMessages(): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->resetErrorBag();
    }
}

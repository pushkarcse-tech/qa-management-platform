<?php

namespace App\Livewire\Admin;

use App\Actions\Roles\UpdateRolePermissions;
use App\Enums\DefaultRole;
use App\Enums\GlobalBypassPermission;
use App\Enums\PermissionKey;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Support\Permission\ProjectScopeResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class RoleOverview extends Component
{
    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(PermissionScopeService $scopeService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_unless($scopeService->hasGlobalPermission($actor, PermissionKey::ROLE_MANAGE), 403);
    }

    public function togglePermission(int $roleId, string $permissionName, UpdateRolePermissions $action, PermissionScopeService $scopeService): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;

        /** @var User $actor */
        $actor = Auth::user();
        abort_unless($scopeService->hasGlobalPermission($actor, PermissionKey::ROLE_MANAGE), 403);

        $role = Role::query()->where('guard_name', 'web')->findOrFail($roleId);

        try {
            $action->toggle($actor, $role, $permissionName);
            $this->feedbackMessage = "Updated [{$permissionName}] on {$role->name}.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function render(PermissionScopeService $scopeService): View
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_unless($scopeService->hasGlobalPermission($actor, PermissionKey::ROLE_MANAGE), 403);

        $globalRoles = Role::query()
            ->with('permissions')
            ->where('guard_name', 'web')
            ->where('project_id', ProjectScopeResolver::GLOBAL_SCOPE_ID)
            ->orderBy('name')
            ->get();

        $projectTemplateRoles = Role::query()
            ->with('permissions')
            ->where('guard_name', 'web')
            ->whereNull('project_id')
            ->whereNotIn('name', DefaultRole::LEGACY_ROLES)
            ->orderBy('name')
            ->get();

        $legacyRoles = Role::query()
            ->where('guard_name', 'web')
            ->whereNull('project_id')
            ->whereIn('name', DefaultRole::LEGACY_ROLES)
            ->orderBy('name')
            ->get();

        $matrix = [];
        foreach ($globalRoles->merge($projectTemplateRoles) as $role) {
            $matrix[$role->id] = $role->permissions->pluck('name')->all();
        }

        return view('livewire.admin.role-overview', [
            'globalRoles' => $globalRoles,
            'projectTemplateRoles' => $projectTemplateRoles,
            'legacyRoles' => $legacyRoles,
            'permissionGroups' => PermissionKey::grouped(),
            'matrix' => $matrix,
            'bypassPermissions' => GlobalBypassPermission::values(),
        ]);
    }
}

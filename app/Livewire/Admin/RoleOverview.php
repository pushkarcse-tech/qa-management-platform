<?php

namespace App\Livewire\Admin;

use App\Enums\GlobalBypassPermission;
use App\Enums\PermissionKey;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Support\Permission\ProjectScopeResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class RoleOverview extends Component
{
    public function mount(PermissionScopeService $scopeService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_unless($scopeService->hasGlobalPermission($actor, PermissionKey::ROLE_MANAGE), 403);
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
            ->orderBy('name')
            ->get();

        return view('livewire.admin.role-overview', [
            'globalRoles' => $globalRoles,
            'projectTemplateRoles' => $projectTemplateRoles,
            'bypassPermissions' => GlobalBypassPermission::values(),
        ]);
    }
}

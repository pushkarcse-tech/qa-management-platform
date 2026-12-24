<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;

class ProjectPolicy
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $this->scopeService->hasGlobalPermission($user, PermissionKey::PROJECT_CREATE);
    }

    /**
     * Viewing project overview/details requires ACTIVE project membership + `project.view`.
     * Global permissions (`project.member.manage`, `project.archive`, `Super Admin`) NEVER grant content access (D-05).
     */
    public function view(User $user, Project $project): bool
    {
        return $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::PROJECT_VIEW);
    }

    public function update(User $user, Project $project): bool
    {
        return ! $project->isArchived()
            && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::PROJECT_UPDATE);
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $this->scopeService->hasGlobalPermission($user, PermissionKey::PROJECT_MEMBER_MANAGE);
    }

    public function archive(User $user, Project $project): bool
    {
        return $this->scopeService->hasGlobalPermission($user, PermissionKey::PROJECT_ARCHIVE);
    }

    public function delete(User $user, Project $project): bool
    {
        // D-25: Projects are archive-only and must never be permanently deleted.
        return false;
    }
}

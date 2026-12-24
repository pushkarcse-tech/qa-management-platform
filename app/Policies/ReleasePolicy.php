<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\Release;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;

class ReleasePolicy
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    public function viewAny(User $user, Project $project): bool
    {
        return $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::RELEASE_VIEW);
    }

    public function view(User $user, Release $release): bool
    {
        return $this->scopeService->hasActiveProjectPermission($user, $release->project, PermissionKey::RELEASE_VIEW);
    }

    public function create(User $user, Project $project): bool
    {
        return ! $project->isArchived()
            && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::RELEASE_CREATE);
    }

    public function update(User $user, Release $release): bool
    {
        return ! $release->project->isArchived()
            && $release->status->allowsEdits()
            && $this->scopeService->hasActiveProjectPermission($user, $release->project, PermissionKey::RELEASE_EDIT);
    }

    public function publish(User $user, Release $release): bool
    {
        return ! $release->project->isArchived()
            && ! $release->status->isTerminal()
            && $this->scopeService->hasActiveProjectPermission($user, $release->project, PermissionKey::RELEASE_PUBLISH);
    }

    public function manageTickets(User $user, Release $release): bool
    {
        return $this->update($user, $release);
    }

    public function delete(User $user, Release $release): bool
    {
        return false;
    }
}

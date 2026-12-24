<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;

class UserPolicy
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    public function viewAny(User $actor): bool
    {
        return $this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_VIEW)
            || $this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_MANAGE);
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->is($target) || $this->viewAny($actor);
    }

    public function manage(User $actor, User $target): bool
    {
        return $this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_MANAGE);
    }

    public function assignGlobalRoles(User $actor, User $target): bool
    {
        return $this->scopeService->hasGlobalPermission($actor, PermissionKey::ROLE_MANAGE);
    }

    public function deactivate(User $actor, User $target): bool
    {
        return ! $actor->is($target)
            && ($this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_DEACTIVATE)
                || $this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_MANAGE));
    }

    public function reactivate(User $actor, User $target): bool
    {
        return $this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_DEACTIVATE)
            || $this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_MANAGE);
    }
}

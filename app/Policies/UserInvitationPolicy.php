<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\Authorization\PermissionScopeService;

class UserInvitationPolicy
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    public function viewAny(User $actor): bool
    {
        return $this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_INVITE)
            || $this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_MANAGE);
    }

    public function create(User $actor): bool
    {
        return $this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_INVITE);
    }

    public function revoke(User $actor, UserInvitation $invitation): bool
    {
        return $this->scopeService->hasGlobalPermission($actor, PermissionKey::USER_INVITE);
    }
}

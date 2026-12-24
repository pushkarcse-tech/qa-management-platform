<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;

class AuditLogPolicy
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    public function viewAny(User $actor): bool
    {
        return $this->scopeService->hasGlobalPermission($actor, PermissionKey::AUDIT_VIEW);
    }

    public function view(User $actor, AuditLog $auditLog): bool
    {
        return $this->scopeService->hasGlobalPermission($actor, PermissionKey::AUDIT_VIEW);
    }

    public function update(User $actor, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $actor, AuditLog $auditLog): bool
    {
        return false;
    }
}

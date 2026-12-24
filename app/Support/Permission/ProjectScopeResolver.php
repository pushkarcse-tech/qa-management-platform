<?php

namespace App\Support\Permission;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

/**
 * Explicit team/project scope resolver for Spatie Permission v8.
 *
 * Uses integer `0` as the sentinel scope ID for global assignments because
 * MySQL 8 forbids NULL values in composite PRIMARY KEY columns on
 * `model_has_roles` / `model_has_permissions`, and auto-increment project IDs
 * always start at 1.
 */
final class ProjectScopeResolver implements PermissionsTeamResolver
{
    public const int GLOBAL_SCOPE_ID = 0;

    private int $scopeId = self::GLOBAL_SCOPE_ID;

    public function getPermissionsTeamId(): int
    {
        return $this->scopeId;
    }

    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        if ($id === null) {
            $this->scopeId = self::GLOBAL_SCOPE_ID;

            return;
        }

        if ($id instanceof Model) {
            $id = $id->getKey();
        }

        if (is_string($id) && ctype_digit($id)) {
            $id = (int) $id;
        }

        if (! is_int($id) || $id < self::GLOBAL_SCOPE_ID) {
            throw new InvalidArgumentException('Permission scope ID must be a non-negative integer.');
        }

        $this->scopeId = $id;
    }
}

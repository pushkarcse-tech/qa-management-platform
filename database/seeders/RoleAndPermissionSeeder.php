<?php

namespace Database\Seeders;

use App\Enums\DefaultRole;
use App\Enums\PermissionKey;
use App\Support\Permission\ProjectScopeResolver;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionKey::values() as $permissionName) {
            Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        foreach (DefaultRole::cases() as $defaultRole) {
            $projectId = $defaultRole->isGlobalOnly()
                ? ProjectScopeResolver::GLOBAL_SCOPE_ID
                : null;

            $roleQuery = Role::query()
                ->where('name', $defaultRole->value)
                ->where('guard_name', 'web');

            if ($projectId === null) {
                $roleQuery->whereNull('project_id');
            } else {
                $roleQuery->where('project_id', $projectId);
            }

            /** @var Role $role */
            $role = $roleQuery->first() ?? Role::query()->create([
                'name' => $defaultRole->value,
                'guard_name' => 'web',
                'project_id' => $projectId,
            ]);

            $permissionNames = array_map(
                static fn (PermissionKey $permission): string => $permission->value,
                $defaultRole->defaultPermissions(),
            );

            $role->syncPermissions($permissionNames);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

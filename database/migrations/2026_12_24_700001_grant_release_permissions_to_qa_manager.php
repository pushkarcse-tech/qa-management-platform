<?php

use App\Enums\DefaultRole;
use App\Enums\PermissionKey;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $keys = [
            PermissionKey::RELEASE_VIEW->value,
            PermissionKey::RELEASE_CREATE->value,
            PermissionKey::RELEASE_EDIT->value,
            PermissionKey::RELEASE_PUBLISH->value,
            PermissionKey::DASHBOARD_VIEW->value,
            PermissionKey::DASHBOARD_EXPORT->value,
        ];

        foreach ($keys as $key) {
            Permission::query()->firstOrCreate(['name' => $key, 'guard_name' => 'web']);
        }

        $qaManager = Role::query()
            ->where('name', DefaultRole::QA_MANAGER->value)
            ->whereNull('project_id')
            ->first();

        $qaManager?->givePermissionTo($keys);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $qaManager = Role::query()
            ->where('name', DefaultRole::QA_MANAGER->value)
            ->whereNull('project_id')
            ->first();

        $qaManager?->revokePermissionTo([
            PermissionKey::RELEASE_CREATE->value,
            PermissionKey::RELEASE_EDIT->value,
            PermissionKey::RELEASE_PUBLISH->value,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};

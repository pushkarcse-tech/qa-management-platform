<?php

use App\Enums\DefaultRole;
use App\Enums\PermissionKey;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Additive, non-destructive role consolidation:
     * - Ensures new QA Manager, test case, test execution, and ticket approval permissions exist.
     * - Ensures a single QA Manager role (project_id = NULL) exists with combined QA Head + PM permissions.
     * - Safely maps any existing QA Head / Project Manager assignments in `model_has_roles` to QA Manager
     *   without deleting historical role rows or touching Developer / Super Admin assignments.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionKey::values() as $permissionName) {
            Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $qaManagerRole = Role::query()
            ->where('name', DefaultRole::QA_MANAGER->value)
            ->where('guard_name', 'web')
            ->whereNull('project_id')
            ->first();

        if ($qaManagerRole === null) {
            $qaManagerRole = Role::query()->create([
                'name' => DefaultRole::QA_MANAGER->value,
                'guard_name' => 'web',
                'project_id' => null,
            ]);
        }

        $qaManagerRole->syncPermissions(array_map(
            static fn (PermissionKey $key): string => $key->value,
            DefaultRole::QA_MANAGER->defaultPermissions(),
        ));

        $qaTesterRole = Role::query()
            ->where('name', DefaultRole::QA_TESTER->value)
            ->where('guard_name', 'web')
            ->whereNull('project_id')
            ->first();

        if ($qaTesterRole !== null) {
            $qaTesterRole->syncPermissions(array_map(
                static fn (PermissionKey $key): string => $key->value,
                DefaultRole::QA_TESTER->defaultPermissions(),
            ));
        }

        // Map any existing QA Head / Project Manager assignments to QA Manager (additive, preserves history).
        $modelHasRoles = config('permission.table_names.model_has_roles', 'model_has_roles');
        $rolePivotKey = config('permission.column_names.role_pivot_key') ?? 'role_id';
        $teamKey = config('permission.column_names.team_foreign_key', 'project_id');
        $morphKey = config('permission.column_names.model_morph_key', 'model_id');

        $legacyIds = Role::query()
            ->whereIn('name', ['QA Head', 'Project Manager'])
            ->where('guard_name', 'web')
            ->pluck('id')
            ->all();

        $migratedCount = 0;

        if ($legacyIds !== []) {
            $rows = DB::table($modelHasRoles)
                ->whereIn($rolePivotKey, $legacyIds)
                ->get();

            foreach ($rows as $row) {
                $inserted = DB::table($modelHasRoles)->insertOrIgnore([
                    $teamKey => $row->{$teamKey},
                    $rolePivotKey => $qaManagerRole->getKey(),
                    $morphKey => $row->{$morphKey},
                    'model_type' => $row->model_type,
                ]);
                $migratedCount += (int) $inserted;
            }
        }

        DB::table('audit_logs')->insert([
            'actor_id' => null,
            'action' => 'role.consolidated',
            'subject_type' => Role::class,
            'subject_id' => $qaManagerRole->getKey(),
            'old_values' => json_encode(['legacy_roles' => ['QA Head', 'Project Manager']]),
            'new_values' => json_encode([
                'consolidated_role' => DefaultRole::QA_MANAGER->value,
                'mapped_assignments' => $migratedCount,
            ]),
            'ip_address' => null,
            'user_agent' => 'migration',
            'request_id' => null,
            'created_at' => now(),
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Intentionally non-destructive: preserve QA Manager role and mapped assignments.
    }
};

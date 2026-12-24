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
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $perm = Permission::query()->firstOrCreate([
            'name' => PermissionKey::TICKET_ASSIGN->value,
            'guard_name' => 'web',
        ]);

        $qaManager = Role::query()
            ->where('name', DefaultRole::QA_MANAGER->value)
            ->where('guard_name', 'web')
            ->whereNull('project_id')
            ->first();

        if ($qaManager !== null && ! $qaManager->hasPermissionTo($perm)) {
            $qaManager->givePermissionTo($perm);

            DB::table('audit_logs')->insert([
                'actor_id' => null,
                'action' => 'role.permission_granted',
                'subject_type' => Role::class,
                'subject_id' => $qaManager->getKey(),
                'old_values' => json_encode([]),
                'new_values' => json_encode([
                    'role' => $qaManager->name,
                    'toggled' => PermissionKey::TICKET_ASSIGN->value,
                    'reason' => 'Allow QA Managers to assign QA Testers to tickets',
                ]),
                'ip_address' => null,
                'user_agent' => 'migration',
                'request_id' => null,
                'created_at' => now(),
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Non-destructive: preserve granted permission.
    }
};

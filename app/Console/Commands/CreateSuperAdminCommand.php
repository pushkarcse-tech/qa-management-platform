<?php

namespace App\Console\Commands;

use App\Enums\DefaultRole;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Support\Permission\ProjectScopeResolver;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'app:create-super-admin
        {--force : Allow creating an additional Super Admin when one already exists}';

    protected $description = 'Interactively bootstrap a global Super Admin account without hardcoded credentials';

    public function handle(PermissionScopeService $scopeService, AuditLogger $auditLogger): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('This command must be run interactively so credentials are entered securely.');

            return self::FAILURE;
        }

        $superAdminRole = Role::query()
            ->where('name', DefaultRole::SUPER_ADMIN->value)
            ->where('guard_name', 'web')
            ->where('project_id', ProjectScopeResolver::GLOBAL_SCOPE_ID)
            ->first();

        if ($superAdminRole === null) {
            if (! $this->confirm('Default roles and permissions have not been seeded yet. Seed them now?', true)) {
                $this->error('Cannot create Super Admin without the Super Admin role.');

                return self::FAILURE;
            }

            $this->call(RoleAndPermissionSeeder::class);

            $superAdminRole = Role::query()
                ->where('name', DefaultRole::SUPER_ADMIN->value)
                ->where('guard_name', 'web')
                ->where('project_id', ProjectScopeResolver::GLOBAL_SCOPE_ID)
                ->firstOrFail();
        }

        $existingCount = DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))
            ->where(config('permission.column_names.role_pivot_key') ?? 'role_id', $superAdminRole->getKey())
            ->where(config('permission.column_names.team_foreign_key', 'project_id'), ProjectScopeResolver::GLOBAL_SCOPE_ID)
            ->count();

        if ($existingCount > 0 && ! $this->option('force')) {
            $this->error("A Super Admin account already exists ({$existingCount} found). Re-run with --force only if you intentionally want an additional Super Admin.");

            return self::FAILURE;
        }

        if ($existingCount > 0 && ! $this->confirm("There are already {$existingCount} Super Admin account(s). Continue creating another?", false)) {
            $this->info('Cancelled.');

            return self::SUCCESS;
        }

        $name = trim((string) $this->ask('Full name'));
        $email = strtolower(trim((string) $this->ask('Email address')));
        $password = (string) $this->secret('Password (minimum 12 chars, mixed case, letters & numbers)');
        $passwordConfirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password, $superAdminRole, $scopeService, $auditLogger): User {
            $user = new User;
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'email_verified_at' => now(),
                'is_active' => true,
            ])->save();

            $scopeService->syncGlobalRoles($user, [$superAdminRole->getKey()]);

            $auditLogger->log(
                action: 'auth.super_admin_bootstrapped',
                subject: $user,
                newValues: [
                    'email' => $user->email,
                    'role' => DefaultRole::SUPER_ADMIN->value,
                    'via' => 'console',
                ],
                actor: null,
            );

            return $user;
        });

        $this->info("Super Admin account created successfully for {$user->email} (ID: {$user->getKey()}).");

        return self::SUCCESS;
    }
}

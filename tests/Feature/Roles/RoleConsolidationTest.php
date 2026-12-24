<?php

namespace Tests\Feature\Roles;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Enums\DefaultRole;
use App\Enums\PermissionKey;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleConsolidationTest extends TestCase
{
    use RefreshDatabase;

    private PermissionScopeService $scopeService;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->scopeService = app(PermissionScopeService::class);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->scopeService->syncGlobalRoles($this->admin, [DefaultRole::SUPER_ADMIN->value]);
    }

    public function test_qa_manager_combines_qa_head_and_project_manager_without_global_admin_permissions(): void
    {
        $qaManagerRole = Role::query()
            ->where('name', DefaultRole::QA_MANAGER->value)
            ->whereNull('project_id')
            ->firstOrFail();

        // Exactly one QA Manager role exists
        $this->assertSame(1, Role::query()->where('name', 'QA Manager')->count());

        // Has combined QA Head + PM + new QA management permissions
        $expectedScoped = [
            PermissionKey::PROJECT_VIEW->value,
            PermissionKey::PROJECT_UPDATE->value,
            PermissionKey::TICKET_VIEW->value,
            PermissionKey::TICKET_APPROVE->value,
            PermissionKey::TICKET_REASSIGN_REVERIFICATION->value,
            PermissionKey::TICKET_REOPEN_CLOSED->value,
            PermissionKey::TICKET_CLOSE->value,
            PermissionKey::TEST_CASE_CREATE->value,
            PermissionKey::TEST_CASE_UPDATE->value,
            PermissionKey::TEST_CASE_ASSIGN->value,
            PermissionKey::TEST_EXECUTION_REVIEW->value,
            PermissionKey::DASHBOARD_VIEW->value,
            PermissionKey::DASHBOARD_EXPORT->value,
        ];

        foreach ($expectedScoped as $perm) {
            $this->assertTrue($qaManagerRole->hasPermissionTo($perm), "Expected QA Manager to have [{$perm}]");
        }

        // Must NOT have ANY global admin permission
        foreach (PermissionKey::globalOnly() as $globalPerm) {
            $this->assertFalse($qaManagerRole->hasPermissionTo($globalPerm), "QA Manager must NOT have [{$globalPerm}]");
        }
    }

    public function test_legacy_roles_cannot_be_assigned_to_new_project_members(): void
    {
        $legacyDev = Role::query()->create(['name' => 'Developer', 'guard_name' => 'web', 'project_id' => null]);
        $project = app(CreateProject::class)->handle($this->admin, ['name' => 'QA Project', 'code' => 'QAP']);
        $user = User::factory()->create(['is_active' => true]);

        $this->expectException(ValidationException::class);
        app(AddProjectMember::class)->handle($this->admin, $project, $user, [$legacyDev->id]);
    }
}

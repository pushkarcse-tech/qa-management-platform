<?php

namespace Tests\Feature\Authorization;

use App\Enums\DefaultRole;
use App\Enums\GlobalBypassPermission;
use App\Enums\PermissionKey;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PermissionIsolationTest extends TestCase
{
    use RefreshDatabase;

    private PermissionScopeService $scopeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->scopeService = app(PermissionScopeService::class);
    }

    public function test_super_admin_has_only_global_permissions_and_no_project_content_access(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $this->scopeService->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        // Global permissions succeed in scope 0
        foreach (GlobalBypassPermission::values() as $perm) {
            $this->assertTrue($this->scopeService->hasGlobalPermission($admin, $perm));
        }

        // Global Super Admin role must NOT leak into any project scope
        $this->assertFalse($this->scopeService->hasRoleInProjectScope($admin, 1, DefaultRole::SUPER_ADMIN->value));
        $this->assertFalse($this->scopeService->hasProjectPermission($admin, 1, PermissionKey::TICKET_VIEW));
        $this->assertFalse($this->scopeService->hasProjectPermission($admin, 1, PermissionKey::TICKET_ATTACHMENT_DOWNLOAD));
        $this->assertFalse($this->scopeService->hasProjectPermission($admin, 1, PermissionKey::RELEASE_VIEW));
        $this->assertFalse($this->scopeService->hasProjectPermission($admin, 1, PermissionKey::GROUP_VIEW));
    }

    public function test_d05_global_bypass_is_strictly_enumerated_and_audited(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $this->scopeService->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        // Exact 8 D-05 permissions allowed and audited
        foreach (GlobalBypassPermission::values() as $permission) {
            $this->assertTrue(
                $this->scopeService->authorizeGlobalBypass($admin, $permission, projectId: 42),
                "Expected D-05 bypass to allow [{$permission}]",
            );
        }

        $this->assertSame(8, AuditLog::query()->where('action', 'auth.global_bypass_used')->count());

        // Project content permissions must NEVER bypass even for Super Admin
        $deniedPermissions = [
            PermissionKey::TICKET_VIEW,
            PermissionKey::TICKET_CREATE,
            PermissionKey::TICKET_PICK,
            PermissionKey::TICKET_RESOLVE,
            PermissionKey::TICKET_ATTACHMENT_DOWNLOAD,
            PermissionKey::RELEASE_VIEW,
            PermissionKey::RELEASE_PUBLISH,
            PermissionKey::GROUP_VIEW,
            PermissionKey::GROUP_MESSAGE,
            PermissionKey::SETTINGS_MANAGE,
            PermissionKey::USER_VIEW,
            PermissionKey::USER_DEACTIVATE,
        ];

        foreach ($deniedPermissions as $permission) {
            $this->assertFalse(
                $this->scopeService->authorizeGlobalBypass($admin, $permission, projectId: 42),
                "Expected D-05 bypass to DENY [{$permission->value}]",
            );
        }

        // Still exactly 8 bypass audit entries — zero for denied attempts
        $this->assertSame(8, AuditLog::query()->where('action', 'auth.global_bypass_used')->count());
    }

    public function test_project_member_manage_does_not_grant_project_content_access(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $this->scopeService->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->assertTrue($this->scopeService->authorizeGlobalBypass($admin, PermissionKey::PROJECT_MEMBER_MANAGE, projectId: 7));
        $this->assertFalse($this->scopeService->hasProjectPermission($admin, 7, PermissionKey::TICKET_VIEW));
        $this->assertFalse($this->scopeService->hasProjectPermission($admin, 7, PermissionKey::TICKET_ATTACHMENT_DOWNLOAD));
        $this->assertFalse($this->scopeService->hasProjectPermission($admin, 7, PermissionKey::RELEASE_VIEW));
        $this->assertFalse($this->scopeService->hasProjectPermission($admin, 7, PermissionKey::GROUP_VIEW));
    }

    public function test_switching_project_context_never_leaks_roles_or_permissions(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        // QA Manager in Project 1; QA Tester in Project 2
        $this->scopeService->syncProjectRoles($user, 1, [DefaultRole::QA_MANAGER->value]);
        $this->scopeService->syncProjectRoles($user, 2, [DefaultRole::QA_TESTER->value]);

        // Repeatedly flip scopes on the SAME model instance
        $this->assertTrue($this->scopeService->hasProjectPermission($user, 1, PermissionKey::TEST_CASE_ASSIGN));
        $this->assertTrue($this->scopeService->hasProjectPermission($user, 1, PermissionKey::TEST_EXECUTION_REVIEW));

        $this->assertFalse($this->scopeService->hasProjectPermission($user, 2, PermissionKey::TEST_CASE_ASSIGN));
        $this->assertFalse($this->scopeService->hasProjectPermission($user, 2, PermissionKey::TEST_EXECUTION_REVIEW));
        $this->assertTrue($this->scopeService->hasProjectPermission($user, 2, PermissionKey::TEST_EXECUTION_CREATE));

        // Project 1 has DASHBOARD_EXPORT; Project 2 does not
        $this->assertTrue($this->scopeService->hasProjectPermission($user, 1, PermissionKey::DASHBOARD_EXPORT));
        $this->assertFalse($this->scopeService->hasProjectPermission($user, 2, PermissionKey::DASHBOARD_EXPORT));

        // Project 3 (unassigned) has nothing
        $this->assertFalse($this->scopeService->hasProjectPermission($user, 3, PermissionKey::TICKET_VIEW));

        // Global scope has nothing
        $this->assertFalse($this->scopeService->hasGlobalPermission($user, PermissionKey::USER_INVITE));
        $this->assertFalse($this->scopeService->hasGlobalPermission($user, PermissionKey::ROLE_MANAGE));
        $this->assertFalse($this->scopeService->hasGlobalPermission($user, PermissionKey::AUDIT_VIEW));
    }

    public function test_permission_union_applies_within_a_project_scope_d04(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->scopeService->syncProjectRoles($user, 10, [
            DefaultRole::QA_TESTER->value,
            DefaultRole::QA_MANAGER->value,
        ]);

        // From QA Tester
        $this->assertTrue($this->scopeService->hasProjectPermission($user, 10, PermissionKey::TICKET_CREATE));
        $this->assertTrue($this->scopeService->hasProjectPermission($user, 10, PermissionKey::TEST_EXECUTION_CREATE));

        // From QA Manager
        $this->assertTrue($this->scopeService->hasProjectPermission($user, 10, PermissionKey::TEST_CASE_ASSIGN));
        $this->assertTrue($this->scopeService->hasProjectPermission($user, 10, PermissionKey::TICKET_REOPEN_CLOSED));

        // Global-only still denied in project scope
        $this->assertFalse($this->scopeService->hasProjectPermission($user, 10, PermissionKey::USER_INVITE));
    }

    public function test_global_role_cannot_be_assigned_to_project_and_project_template_cannot_be_assigned_globally(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        try {
            $this->scopeService->syncProjectRoles($user, 1, [DefaultRole::SUPER_ADMIN->value]);
            $this->fail('Expected InvalidArgumentException when assigning Super Admin inside a project scope.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $this->expectException(InvalidArgumentException::class);
        $this->scopeService->syncGlobalRoles($user, [DefaultRole::QA_MANAGER->value]);
    }

    public function test_inactive_user_loses_all_permission_checks_immediately(): void
    {
        $admin = User::factory()->inactive()->create();
        $this->scopeService->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);
        $this->scopeService->syncProjectRoles($admin, 1, [DefaultRole::QA_MANAGER->value]);

        $this->assertFalse($this->scopeService->hasGlobalPermission($admin, PermissionKey::USER_INVITE));
        $this->assertFalse($this->scopeService->hasProjectPermission($admin, 1, PermissionKey::TICKET_VIEW));
        $this->assertFalse($this->scopeService->authorizeGlobalBypass($admin, PermissionKey::PROJECT_CREATE, projectId: 1));
    }

    public function test_non_admin_receives_403_on_all_admin_routes(): void
    {
        $dev = User::factory()->create(['is_active' => true]);
        $this->scopeService->syncProjectRoles($dev, 1, [DefaultRole::QA_MANAGER->value]);

        $this->actingAs($dev)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($dev)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($dev)->get(route('admin.audit-logs.index'))->assertForbidden();

        // Admin can access all 3
        $admin = User::factory()->create(['is_active' => true]);
        $this->scopeService->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.roles.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.audit-logs.index'))->assertOk();
    }
}

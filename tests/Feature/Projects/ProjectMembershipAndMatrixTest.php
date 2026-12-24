<?php

namespace Tests\Feature\Projects;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\Projects\RemoveProjectMember;
use App\Actions\Projects\UpdateProjectMemberRoles;
use App\Actions\Roles\UpdateRolePermissions;
use App\Enums\DefaultRole;
use App\Enums\PermissionKey;
use App\Livewire\Admin\RoleOverview;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Support\Permission\ProjectScopeResolver;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectMembershipAndMatrixTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private PermissionScopeService $scopeService;

    private Project $projectA;

    private Project $projectB;

    private Role $managerRole;

    private Role $qaRole;

    private Role $superAdminRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->scopeService = app(PermissionScopeService::class);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->scopeService->syncGlobalRoles($this->admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->projectA = app(CreateProject::class)->handle($this->admin, ['name' => 'Alpha', 'code' => 'ALP']);
        $this->projectB = app(CreateProject::class)->handle($this->admin, ['name' => 'Beta', 'code' => 'BET']);

        $this->managerRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $this->qaRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();
        $this->superAdminRole = Role::query()->where('name', DefaultRole::SUPER_ADMIN->value)->where('project_id', ProjectScopeResolver::GLOBAL_SCOPE_ID)->firstOrFail();
    }

    public function test_add_update_remove_and_readd_member_lifecycle(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        // Add with QA Tester role
        $member = app(AddProjectMember::class)->handle($this->admin, $this->projectA, $user, [$this->qaRole->id]);
        $this->assertTrue($this->projectA->hasActiveMember($user));
        $this->assertTrue($this->scopeService->hasActiveProjectPermission($user, $this->projectA, PermissionKey::TEST_EXECUTION_CREATE));
        $this->assertFalse($this->scopeService->hasActiveProjectPermission($user, $this->projectA, PermissionKey::TEST_CASE_ASSIGN));
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.member.added', 'subject_id' => $this->projectA->id]);

        // Add QA Manager too (D-04 union)
        app(UpdateProjectMemberRoles::class)->handle($this->admin, $this->projectA, $member, [$this->qaRole->id, $this->managerRole->id]);
        $this->assertTrue($this->scopeService->hasActiveProjectPermission($user, $this->projectA, PermissionKey::TEST_EXECUTION_CREATE));
        $this->assertTrue($this->scopeService->hasActiveProjectPermission($user, $this->projectA, PermissionKey::TEST_CASE_ASSIGN));
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.member.roles_updated', 'subject_id' => $this->projectA->id]);

        // Remove immediately revokes access and clears Spatie project roles (D-26)
        app(RemoveProjectMember::class)->handle($this->admin, $this->projectA, $member);
        $this->assertFalse($this->projectA->hasActiveMember($user));
        $this->assertFalse($this->scopeService->hasActiveProjectPermission($user, $this->projectA, PermissionKey::PROJECT_VIEW));
        $this->assertFalse($this->scopeService->hasProjectPermission($user, $this->projectA->id, PermissionKey::TEST_CASE_ASSIGN));
        $this->assertCount(0, $this->scopeService->projectRolesFor($user, $this->projectA->id));
        $this->actingAs($user)->get(route('projects.show', $this->projectA))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.member.removed', 'subject_id' => $this->projectA->id]);

        // Re-add cleanly reactivates membership with QA Tester role only
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $user, [$this->qaRole->id]);
        $this->assertTrue($this->projectA->hasActiveMember($user));
        $this->assertTrue($this->scopeService->hasActiveProjectPermission($user, $this->projectA, PermissionKey::TEST_EXECUTION_CREATE));
        $this->assertFalse($this->scopeService->hasActiveProjectPermission($user, $this->projectA, PermissionKey::TEST_CASE_ASSIGN));
    }

    public function test_inactive_user_and_global_roles_are_rejected_for_project_membership(): void
    {
        $inactive = User::factory()->inactive()->create();

        try {
            app(AddProjectMember::class)->handle($this->admin, $this->projectA, $inactive, [$this->qaRole->id]);
            $this->fail('Expected ValidationException when adding inactive user.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('user_id', $e->errors());
        }

        $active = User::factory()->create(['is_active' => true]);

        $this->expectException(ValidationException::class);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $active, [$this->superAdminRole->id]);
    }

    public function test_project_roles_are_isolated_across_projects_and_cache_flushes(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $user, [$this->managerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectB, $user, [$this->qaRole->id]);

        $this->assertTrue($this->scopeService->hasActiveProjectPermission($user, $this->projectA, PermissionKey::TEST_CASE_ASSIGN));
        $this->assertFalse($this->scopeService->hasActiveProjectPermission($user, $this->projectB, PermissionKey::TEST_CASE_ASSIGN));
        $this->assertTrue($this->scopeService->hasActiveProjectPermission($user, $this->projectA, PermissionKey::DASHBOARD_EXPORT));
        $this->assertFalse($this->scopeService->hasActiveProjectPermission($user, $this->projectB, PermissionKey::DASHBOARD_EXPORT));

        $this->actingAs($user)->get(route('projects.show', $this->projectA))->assertOk();
        $this->actingAs($user)->get(route('projects.show', $this->projectB))->assertOk();
        $this->actingAs($user)->get(route('projects.members', $this->projectA))->assertForbidden();
    }

    public function test_project_member_manage_grants_membership_page_only_not_content_access(): void
    {
        $this->actingAs($this->admin)->get(route('projects.members', $this->projectA))->assertOk();
        $this->actingAs($this->admin)->get(route('projects.show', $this->projectA))->assertForbidden();
        $this->actingAs($this->admin)->get(route('projects.settings', $this->projectA))->assertForbidden();
    }

    public function test_permission_matrix_enforces_d05_boundaries_and_audits_changes(): void
    {
        // Allowed: toggle a scoped permission on QA Tester template
        $this->assertFalse($this->qaRole->hasPermissionTo('project.update'));

        Livewire::actingAs($this->admin)
            ->test(RoleOverview::class)
            ->call('togglePermission', $this->qaRole->id, 'project.update');

        $this->assertTrue($this->qaRole->fresh()->hasPermissionTo('project.update'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.permission_granted', 'subject_id' => $this->qaRole->id]);

        // Blocked: Super Admin cannot be granted project content permissions
        try {
            app(UpdateRolePermissions::class)->toggle($this->admin, $this->superAdminRole, PermissionKey::TICKET_VIEW->value);
            $this->fail('Expected ValidationException when granting ticket.view to Super Admin.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('permission', $e->errors());
        }

        // Blocked: Project template cannot be granted global administrative permissions
        $this->expectException(ValidationException::class);
        app(UpdateRolePermissions::class)->toggle($this->admin, $this->qaRole, PermissionKey::USER_INVITE->value);
    }
}

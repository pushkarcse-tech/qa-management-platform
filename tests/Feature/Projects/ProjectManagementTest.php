<?php

namespace Tests\Feature\Projects;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\ArchiveProject;
use App\Actions\Projects\CreateProject;
use App\Actions\Projects\ManageProjectTaxonomy;
use App\Actions\Projects\RestoreProject;
use App\Actions\Projects\UpdateProject;
use App\Enums\DefaultRole;
use App\Livewire\Projects\CreateProjectForm;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private PermissionScopeService $scopeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->scopeService = app(PermissionScopeService::class);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->scopeService->syncGlobalRoles($this->admin, [DefaultRole::SUPER_ADMIN->value]);
    }

    public function test_only_users_with_project_create_can_create_projects(): void
    {
        $regularUser = User::factory()->create(['is_active' => true]);

        $this->actingAs($regularUser)
            ->get(route('projects.create'))
            ->assertForbidden();

        Livewire::actingAs($regularUser)
            ->test(CreateProjectForm::class)
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(CreateProject::class)->handle($regularUser, ['name' => 'Blocked', 'code' => 'BLK']);
    }

    public function test_creating_project_seeds_d18_defaults_audits_and_does_not_auto_add_creator(): void
    {
        $project = app(CreateProject::class)->handle($this->admin, [
            'name' => 'Customer Portal',
            'code' => 'cpr',
            'description' => 'Core customer web application',
        ]);

        $this->assertSame('CPR', $project->code);
        $this->assertSame('Asia/Kolkata', $project->timezone);
        $this->assertFalse($project->isArchived());
        $this->assertCount(4, $project->severities);
        $this->assertCount(4, $project->priorities);
        $this->assertCount(3, $project->environments);
        $this->assertEqualsCanonicalizing(
            ['Critical', 'High', 'Medium', 'Low'],
            $project->severities->pluck('name')->all(),
        );
        $this->assertEqualsCanonicalizing(
            ['P1 Urgent', 'P2 High', 'P3 Normal', 'P4 Low'],
            $project->priorities->pluck('name')->all(),
        );

        // D-05: Creator is NOT automatically a project member or granted content access
        $this->assertFalse($project->hasActiveMember($this->admin));
        $this->actingAs($this->admin)->get(route('projects.show', $project))->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'project.created',
            'subject_id' => $project->id,
            'actor_id' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.global_bypass_used',
            'actor_id' => $this->admin->id,
        ]);
    }

    public function test_project_code_must_be_valid_and_unique(): void
    {
        app(CreateProject::class)->handle($this->admin, ['name' => 'Alpha', 'code' => 'ALP']);

        try {
            app(CreateProject::class)->handle($this->admin, ['name' => 'Duplicate', 'code' => 'ALP']);
            $this->fail('Expected ValidationException on duplicate project code.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
        }

        $this->expectException(ValidationException::class);
        app(CreateProject::class)->handle($this->admin, ['name' => 'Bad Code', 'code' => '1bad-code']);
    }

    public function test_project_cannot_be_hard_deleted_and_archive_restore_are_audited(): void
    {
        $project = app(CreateProject::class)->handle($this->admin, ['name' => 'Archive Me', 'code' => 'ARC']);

        try {
            $project->delete();
            $this->fail('Expected LogicException when attempting to hard-delete a project (D-25).');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $nonAdmin = User::factory()->create(['is_active' => true]);
        try {
            app(ArchiveProject::class)->handle($nonAdmin, $project);
            $this->fail('Expected AuthorizationException when unauthorized user archives project.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $archived = app(ArchiveProject::class)->handle($this->admin, $project);
        $this->assertTrue($archived->isArchived());
        $this->assertNotNull($archived->archived_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.archived', 'subject_id' => $project->id]);

        $restored = app(RestoreProject::class)->handle($this->admin, $archived);
        $this->assertFalse($restored->isArchived());
        $this->assertNull($restored->archived_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.restored', 'subject_id' => $project->id]);
    }

    public function test_project_listing_is_isolated_to_members_and_direct_urls_enforce_scope(): void
    {
        $projectA = app(CreateProject::class)->handle($this->admin, ['name' => 'Project Alpha', 'code' => 'ALP']);
        $projectB = app(CreateProject::class)->handle($this->admin, ['name' => 'Project Beta', 'code' => 'BET']);

        $qaTesterRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();
        $member = User::factory()->create(['is_active' => true]);
        app(AddProjectMember::class)->handle($this->admin, $projectA, $member, [$qaTesterRole->id]);

        $this->actingAs($member)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Project Alpha')
            ->assertDontSee('Project Beta');

        $this->actingAs($member)->get(route('projects.show', $projectA))->assertOk()->assertSee('Project Alpha');
        $this->actingAs($member)->get(route('projects.show', $projectB))->assertForbidden();
        $this->actingAs($member)->get(route('projects.show', ['project' => 999999]))->assertNotFound();

        // Super Admin sees metadata rows in listing, never content overview without membership
        $this->actingAs($this->admin)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Metadata only');

        $this->actingAs($this->admin)->get(route('projects.show', $projectA))->assertForbidden();
    }

    public function test_project_update_and_taxonomy_require_project_update_permission_and_active_project(): void
    {
        $project = app(CreateProject::class)->handle($this->admin, ['name' => 'Editable', 'code' => 'EDT']);

        $qaTesterRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();
        $tester = User::factory()->create(['is_active' => true]);
        app(AddProjectMember::class)->handle($this->admin, $project, $tester, [$qaTesterRole->id]);

        // QA Tester does NOT have project.update by default
        $this->actingAs($tester)->get(route('projects.settings', $project))->assertForbidden();

        // Grant project.update to QA Tester template role temporarily
        $qaTesterRole->givePermissionTo('project.update');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($tester)->get(route('projects.settings', $project))->assertOk();

        $updated = app(UpdateProject::class)->handle($tester, $project, [
            'name' => 'Editable Renamed',
            'description' => 'Updated desc',
            'timezone' => 'UTC',
        ]);
        $this->assertSame('Editable Renamed', $updated->name);
        $this->assertSame('EDT', $updated->code); // immutable
        $this->assertSame('UTC', $updated->timezone);

        $module = app(ManageProjectTaxonomy::class)->addItem($tester, $updated, 'module', 'Billing');
        $this->assertTrue($module->is_active);
        app(ManageProjectTaxonomy::class)->toggleActive($tester, $updated, 'module', $module->id);
        $this->assertFalse($module->fresh()->is_active);

        $this->assertDatabaseHas('audit_logs', ['action' => 'project.updated', 'subject_id' => $project->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.taxonomy_added', 'subject_id' => $project->id]);

        // Archiving blocks further edits
        app(ArchiveProject::class)->handle($this->admin, $updated);
        $this->expectException(AuthorizationException::class);
        app(UpdateProject::class)->handle($tester, $updated->fresh(), ['name' => 'Should Fail', 'timezone' => 'UTC']);
    }

    public function test_inactive_user_cannot_access_project_routes(): void
    {
        $project = app(CreateProject::class)->handle($this->admin, ['name' => 'Secured', 'code' => 'SEC']);
        $qaTesterRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $user = User::factory()->create(['is_active' => true]);
        app(AddProjectMember::class)->handle($this->admin, $project, $user, [$qaTesterRole->id]);

        $user->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();

        $this->actingAs($user->fresh())->get(route('projects.index'))->assertRedirect(route('login'));
        $this->actingAs($user->fresh())->get(route('projects.show', $project))->assertRedirect(route('login'));
        $this->assertFalse($this->scopeService->hasActiveProjectPermission($user->fresh(), $project, 'project.view'));
        $this->assertGreaterThan(0, AuditLog::query()->count());
    }

    public function test_project_create_only_global_role_cannot_enumerate_non_member_projects(): void
    {
        app(CreateProject::class)->handle($this->admin, ['name' => 'Hidden Project', 'code' => 'HID']);

        $creatorRole = Role::query()->create([
            'name' => 'Project Creator',
            'guard_name' => 'web',
            'project_id' => 0,
        ]);
        $creatorRole->givePermissionTo('project.create');

        $creator = User::factory()->create(['is_active' => true]);
        $this->scopeService->syncGlobalRoles($creator, [$creatorRole->id]);

        $this->actingAs($creator)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertDontSee('Hidden Project');
    }
}

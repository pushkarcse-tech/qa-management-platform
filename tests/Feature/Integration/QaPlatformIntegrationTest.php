<?php

namespace Tests\Feature\Integration;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Enums\DefaultRole;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Chat\ProjectChatService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QaPlatformIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_aware_dashboards_and_navigation_visibility(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $scope = app(PermissionScopeService::class);

        $admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        /** @var Project $project */
        $project = app(CreateProject::class)->handle($admin, ['name' => 'Integrated App', 'code' => 'INT']);

        $managerRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $manager = User::factory()->create(['is_active' => true]);
        $tester = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($admin, $project, $manager, [$managerRole->id]);
        app(AddProjectMember::class)->handle($admin, $project, $tester, [$testerRole->id]);

        $ticket = app(CreateTicket::class)->handle($tester, $project, [
            'title' => 'Dashboard ticket',
            'description' => 'Check real metrics',
            'severity_id' => $project->severities()->first()->id,
            'priority_id' => $project->priorities()->first()->id,
        ]);

        // Manager sees QA Manager Overview + Approvals nav link + unread chat
        app(ProjectChatService::class)->sendMessage($tester, $project, 'Please review INT-1');

        $this->actingAs($manager)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('QA Manager Overview')
            ->assertSee('Approvals')
            ->assertSee('Tickets awaiting review');

        // Tester sees QA Tester Workspace and does NOT see Approvals nav link
        $this->actingAs($tester)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('QA Tester Workspace')
            ->assertDontSee('QA Manager Overview')
            ->assertDontSee('Approval Inbox');

        // Approve & create test case -> verify links on project overview
        $ticket = app(ReviewTicket::class)->handle($manager, $ticket, 'approved', 'Good');
        app(CreateTestCase::class)->handle($manager, $ticket, [
            'title' => 'Check metrics',
            'test_steps' => 'Open dashboard',
            'expected_result' => 'Accurate counts',
            'priority_id' => $project->priorities()->first()->id,
            'assigned_tester_id' => $tester->id,
        ]);

        $this->actingAs($manager)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Tickets')
            ->assertSee('Testing')
            ->assertSee('Chat');
    }
}

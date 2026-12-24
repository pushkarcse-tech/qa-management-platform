<?php

namespace Tests\Feature\Assignments;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\TestCases\AssignTestCase;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\SubmitTestExecution;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\PickTicket;
use App\Actions\Tickets\ReassignTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Enums\DefaultRole;
use App\Enums\TestCaseStatus;
use App\Livewire\Projects\ProjectTestingOverview;
use App\Livewire\Tickets\TicketDetail;
use App\Models\Project;
use App\Models\TestExecution;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QaAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $testerA;

    private User $testerB;

    private User $testerOtherProject;

    private Project $projectA;

    private Project $projectB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $scope = app(PermissionScopeService::class);
        $this->admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($this->admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->projectA = app(CreateProject::class)->handle($this->admin, ['name' => 'Alpha', 'code' => 'ALP']);
        $this->projectB = app(CreateProject::class)->handle($this->admin, ['name' => 'Beta', 'code' => 'BET']);

        $managerRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $this->manager = User::factory()->create(['is_active' => true]);
        $this->testerA = User::factory()->create(['is_active' => true]);
        $this->testerB = User::factory()->create(['is_active' => true]);
        $this->testerOtherProject = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->manager, [$managerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->testerA, [$testerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->testerB, [$testerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectB, $this->testerOtherProject, [$testerRole->id]);
    }

    public function test_ticket_assignment_on_creation_reassignment_unassignment_and_history(): void
    {
        // Unassigned ticket creation works
        $unassigned = app(CreateTicket::class)->handle($this->testerA, $this->projectA, [
            'title' => 'Unassigned bug',
            'description' => 'Steps',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);
        $this->assertNull($unassigned->current_assignee_id);

        // QA Manager assigns testerA on creation
        $ticket = app(CreateTicket::class)->handle($this->manager, $this->projectA, [
            'title' => 'Assigned bug',
            'description' => 'Steps',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
            'assigned_tester_id' => $this->testerA->id,
        ]);
        $this->assertSame($this->testerA->id, $ticket->current_assignee_id);
        $this->assertCount(1, $ticket->assignments);

        // Reassign to testerB
        $ticket = app(ReassignTicket::class)->handle($this->manager, $ticket, $this->testerB, 'Load balance');
        $this->assertSame($this->testerB->id, $ticket->current_assignee_id);
        $this->assertCount(2, $ticket->fresh()->assignments);
        $this->assertSame(1, $ticket->assignments()->whereNull('ended_at')->count());

        // Unassign preserves history
        $ticket = app(ReassignTicket::class)->handle($this->manager, $ticket, null, 'Clearing owner');
        $this->assertNull($ticket->current_assignee_id);
        $this->assertSame(0, $ticket->assignments()->whereNull('ended_at')->count());
        $this->assertCount(2, $ticket->fresh()->assignments);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ticket.unassigned', 'subject_id' => $ticket->id]);
    }

    public function test_many_to_one_test_cases_per_tester_and_independence_from_ticket_assignment(): void
    {
        $ticket1 = app(CreateTicket::class)->handle($this->testerA, $this->projectA, [
            'title' => 'Login Functionality',
            'description' => 'Full login QA',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);
        $ticket1 = app(ReviewTicket::class)->handle($this->manager, $ticket1, 'approved', 'Ready');
        $ticket1 = app(ReassignTicket::class)->handle($this->manager, $ticket1, $this->testerA, 'Initial owner');

        $ticket2 = app(CreateTicket::class)->handle($this->testerB, $this->projectA, [
            'title' => 'Password Reset',
            'description' => 'Reset flow QA',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);
        $ticket2 = app(ReviewTicket::class)->handle($this->manager, $ticket2, 'approved', 'Ready');
        $ticket2 = app(ReassignTicket::class)->handle($this->manager, $ticket2, $this->testerB, 'Initial owner');

        $createTc = app(CreateTestCase::class);
        $pid = $this->projectA->priorities()->first()->id;

        // Assign 3 test cases on ticket1 + 1 on ticket2 to testerA (many-to-one!)
        $tc1 = $createTc->handle($this->manager, $ticket1, ['title' => 'Valid login', 'test_steps' => 'Step', 'expected_result' => 'OK', 'priority_id' => $pid, 'assigned_tester_id' => $this->testerA->id]);
        $tc2 = $createTc->handle($this->manager, $ticket1, ['title' => 'Invalid password', 'test_steps' => 'Step', 'expected_result' => 'Error', 'priority_id' => $pid, 'assigned_tester_id' => $this->testerA->id]);
        $tc3 = $createTc->handle($this->manager, $ticket1, ['title' => 'Account lockout', 'test_steps' => 'Step', 'expected_result' => 'Locked', 'priority_id' => $pid, 'assigned_tester_id' => $this->testerA->id]);
        $tc4 = $createTc->handle($this->manager, $ticket2, ['title' => 'Reset token expiry', 'test_steps' => 'Step', 'expected_result' => 'Expired', 'priority_id' => $pid, 'assigned_tester_id' => $this->testerA->id]);

        // Execute tc1 before reassigning tc2
        app(SubmitTestExecution::class)->handle($this->testerA, $tc1, 'pass', 'Works');

        // Reassign ticket1 to testerB — test cases MUST remain assigned to testerA!
        app(ReassignTicket::class)->handle($this->manager, $ticket1, $this->testerB, 'Ticket owner changed');
        $this->assertSame($this->testerA->id, $tc1->fresh()->assigned_tester_id);
        $this->assertSame($this->testerA->id, $tc2->fresh()->assigned_tester_id);
        $this->assertSame($this->testerA->id, $tc3->fresh()->assigned_tester_id);

        // Reassign tc2 to testerB — tc1, tc3, tc4 stay with testerA, and ticket1 stays with testerB!
        app(AssignTestCase::class)->handle($this->manager, $tc2, $this->testerB, 'Rebalancing');
        $this->assertSame($this->testerB->id, $tc2->fresh()->assigned_tester_id);
        $this->assertSame($this->testerA->id, $tc1->fresh()->assigned_tester_id);
        $this->assertSame($this->testerA->id, $tc3->fresh()->assigned_tester_id);
        $this->assertSame($this->testerA->id, $tc4->fresh()->assigned_tester_id);

        // Reassignment immediately updates execution authorization while keeping tc1 history
        $this->assertSame(1, $tc1->executions()->count());
        $this->assertFalse($this->testerA->can('create', [TestExecution::class, $tc2->fresh()]));
        $this->assertTrue($this->testerB->can('create', [TestExecution::class, $tc2->fresh()]));

        // Unassign tc3
        app(AssignTestCase::class)->handle($this->manager, $tc3, null, 'Temporarily unassigned');
        $this->assertNull($tc3->fresh()->assigned_tester_id);
        $this->assertSame(TestCaseStatus::READY, $tc3->fresh()->status);

        // Workload view renders accurately in ProjectTestingOverview
        Livewire::actingAs($this->manager)
            ->test(ProjectTestingOverview::class, ['project' => $this->projectA])
            ->assertSee($this->testerA->name)
            ->assertSee($this->testerB->name)
            ->set('testerFilter', (string) $this->testerA->id)
            ->assertSee($tc1->code)
            ->assertDontSee($tc2->code);
    }

    public function test_invalid_cross_project_inactive_and_super_admin_assignments_are_rejected(): void
    {
        $ticket = app(CreateTicket::class)->handle($this->manager, $this->projectA, [
            'title' => 'Security check',
            'description' => 'Testing eligibility',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);

        $inactive = User::factory()->inactive()->create();

        foreach ([$this->admin, $this->testerOtherProject, $inactive] as $invalid) {
            try {
                app(ReassignTicket::class)->handle($this->manager, $ticket, $invalid);
                $this->fail('Expected ValidationException assigning invalid user to ticket.');
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }

        // QA Tester cannot assign tickets
        $this->expectException(AuthorizationException::class);
        app(ReassignTicket::class)->handle($this->testerA, $ticket, $this->testerB);
    }

    public function test_ticket_reassignment_does_not_unlock_d07_locked_fields(): void
    {
        $legacyDevRole = Role::query()->firstOrCreate(['name' => 'Legacy Workflow Actor', 'guard_name' => 'web', 'project_id' => null]);
        $legacyDevRole->syncPermissions(['project.view', 'ticket.view', 'ticket.pick']);
        $dev = User::factory()->create(['is_active' => true]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $dev, [$legacyDevRole->id]);

        $ticket = app(CreateTicket::class)->handle($this->manager, $this->projectA, [
            'title' => 'Locked fields check',
            'description' => 'Repro',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);
        $ticket = app(PickTicket::class)->handle($dev, $ticket);
        $ticket = app(ReassignTicket::class)->handle($this->manager, $ticket, $this->testerA, 'Assign QA');

        $this->assertFalse($ticket->status->allowsCoreFieldEdits());
        $this->assertFalse($this->manager->can('update', $ticket));
    }

    public function test_ticket_detail_eligible_testers_require_test_execution_create(): void
    {
        $reverifyOnlyRole = Role::query()->firstOrCreate(['name' => 'Reverify Only Test Role', 'guard_name' => 'web', 'project_id' => null]);
        $reverifyOnlyRole->syncPermissions(['project.view', 'ticket.view', 'ticket.reverify']);
        $reverifyOnlyUser = User::factory()->create(['is_active' => true]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $reverifyOnlyUser, [$reverifyOnlyRole->id]);

        $ticket = app(CreateTicket::class)->handle($this->testerA, $this->projectA, [
            'title' => 'Eligible tester dropdown check',
            'description' => 'Must exclude users without test_execution.create',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);

        Livewire::actingAs($this->manager)
            ->test(TicketDetail::class, ['project' => $this->projectA, 'ticket' => $ticket])
            ->assertSee($this->testerA->email)
            ->assertDontSee($reverifyOnlyUser->email);
    }
}

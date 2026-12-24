<?php

namespace Tests\Feature\TestCases;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\ReviewTestExecution;
use App\Actions\TestCases\SubmitTestExecution;
use App\Actions\Tickets\CompleteTicketTesting;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Enums\DefaultRole;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $tester;

    private Project $project;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $scope = app(PermissionScopeService::class);
        $admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->project = app(CreateProject::class)->handle($admin, ['name' => 'QA Suite', 'code' => 'QAS']);

        $managerRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $this->manager = User::factory()->create(['is_active' => true]);
        $this->tester = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($admin, $this->project, $this->manager, [$managerRole->id]);
        app(AddProjectMember::class)->handle($admin, $this->project, $this->tester, [$testerRole->id]);

        $this->ticket = app(CreateTicket::class)->handle($this->tester, $this->project, [
            'title' => 'Filter bug',
            'description' => 'Filter returns empty set',
            'severity_id' => $this->project->severities()->first()->id,
            'priority_id' => $this->project->priorities()->first()->id,
        ]);

        $this->ticket = app(ReviewTicket::class)->handle($this->manager, $this->ticket, 'approved', 'Approved for testing');
    }

    public function test_ticket_cannot_close_until_at_least_one_test_case_is_accepted(): void
    {
        $complete = app(CompleteTicketTesting::class);

        // No test cases yet -> blocked
        try {
            $complete->handle($this->manager, $this->ticket);
            $this->fail('Expected ValidationException when closing ticket with zero test cases.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $tc = app(CreateTestCase::class)->handle($this->manager, $this->ticket, [
            'title' => 'Filter returns matching rows',
            'test_steps' => 'Apply filter',
            'expected_result' => 'Matching rows returned',
            'priority_id' => $this->project->priorities()->first()->id,
            'assigned_tester_id' => $this->tester->id,
        ]);

        // Test case exists, not accepted -> still blocked!
        try {
            $complete->handle($this->manager, $this->ticket);
            $this->fail('Expected ValidationException when closing ticket with unaccepted test cases.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $exec = app(SubmitTestExecution::class)->handle($this->tester, $tc, 'pass', 'Verified');

        // Executed pass, not yet reviewed -> still blocked!
        try {
            $complete->handle($this->manager, $this->ticket);
            $this->fail('Expected ValidationException when execution is not yet reviewed/accepted.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        app(ReviewTestExecution::class)->handle($this->manager, $exec, true, 'Accepted');

        $closed = $complete->handle($this->manager, $this->ticket->fresh(), 'QA complete');
        $this->assertSame(TicketStatus::CLOSED, $closed->status);
        $this->assertNotNull($closed->closed_at);
    }

    public function test_qa_manager_testing_overview_and_tester_personal_view(): void
    {
        $tc = app(CreateTestCase::class)->handle($this->manager, $this->ticket, [
            'title' => 'Case visible in both views',
            'test_steps' => 'Run',
            'expected_result' => 'OK',
            'priority_id' => $this->project->priorities()->first()->id,
            'assigned_tester_id' => $this->tester->id,
        ]);

        // QA Manager accesses project testing overview; Tester receives 403
        $this->actingAs($this->manager)
            ->get(route('projects.testing.overview', $this->project))
            ->assertOk()
            ->assertSee($tc->code);

        $this->actingAs($this->tester)
            ->get(route('projects.testing.overview', $this->project))
            ->assertForbidden();

        // Tester sees assigned case in personal view
        $this->actingAs($this->tester)
            ->get(route('test-cases.mine'))
            ->assertOk()
            ->assertSee($tc->code);

        // Ticket detail shows progress summary
        $this->actingAs($this->manager)
            ->get(route('projects.tickets.show', [$this->project, $this->ticket]))
            ->assertOk()
            ->assertSee('Test Cases & Testing Progress')
            ->assertSee($tc->code);
    }
}

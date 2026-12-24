<?php

namespace Tests\Feature\TestCases;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\TestCases\AssignTestCase;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\UpdateTestCase;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Enums\DefaultRole;
use App\Enums\TestCaseStatus;
use App\Enums\TicketReviewStatus;
use App\Livewire\TestCases\TestCaseForm;
use App\Models\Project;
use App\Models\TestCase as QaTestCase;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TestCaseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $tester1;

    private User $tester2;

    private User $testerB;

    private Project $projectA;

    private Project $projectB;

    private Ticket $ticketA;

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
        $this->tester1 = User::factory()->create(['is_active' => true]);
        $this->tester2 = User::factory()->create(['is_active' => true]);
        $this->testerB = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->manager, [$managerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->tester1, [$testerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->tester2, [$testerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectB, $this->testerB, [$testerRole->id]);

        $this->ticketA = app(CreateTicket::class)->handle($this->tester1, $this->projectA, [
            'title' => 'Checkout failure',
            'description' => 'Payment fails on retry',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);

        $this->ticketA = app(ReviewTicket::class)->handle($this->manager, $this->ticketA, 'approved', 'Approved for test authoring');
    }

    public function test_qa_manager_creates_multiple_test_cases_and_assigns_safely(): void
    {
        $tc1 = app(CreateTestCase::class)->handle($this->manager, $this->ticketA, [
            'title' => 'Retry with valid card',
            'test_steps' => "1. Checkout\n2. Retry",
            'expected_result' => 'Order succeeds',
            'priority_id' => $this->projectA->priorities()->first()->id,
            'assigned_tester_id' => $this->tester1->id,
        ]);

        $tc2 = app(CreateTestCase::class)->handle($this->manager, $this->ticketA, [
            'title' => 'Retry with expired card',
            'test_steps' => "1. Checkout\n2. Retry expired card",
            'expected_result' => 'Clear error message shown',
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);

        $this->assertSame('ALP-TC-1', $tc1->code);
        $this->assertSame('ALP-TC-2', $tc2->code);
        $this->assertSame(TestCaseStatus::ASSIGNED, $tc1->status);
        $this->assertSame(TestCaseStatus::READY, $tc2->status);
        $this->assertCount(2, $this->ticketA->testCases);

        // Update test case
        $updated = app(UpdateTestCase::class)->handle($this->manager, $tc2, [
            'title' => 'Retry with expired card v2',
            'test_steps' => 'Updated steps',
            'expected_result' => 'Updated expected',
            'priority_id' => $tc2->priority_id,
        ]);
        $this->assertSame('Retry with expired card v2', $updated->title);

        // Assign to tester2
        $assigned = app(AssignTestCase::class)->handle($this->manager, $updated, $this->tester2, 'Sprint 1 coverage');
        $this->assertSame($this->tester2->id, $assigned->assigned_tester_id);
        $this->assertSame(TestCaseStatus::ASSIGNED, $assigned->status);
        $this->assertDatabaseHas('test_case_history', ['test_case_id' => $tc2->id, 'event_type' => 'assigned', 'to_user_id' => $this->tester2->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'test_case.assigned', 'subject_id' => $tc2->id]);
    }

    public function test_tester_isolation_cross_project_rejection_and_d05_boundary(): void
    {
        $tc = app(CreateTestCase::class)->handle($this->manager, $this->ticketA, [
            'title' => 'Verify session expiry',
            'test_steps' => 'Wait 120 minutes',
            'expected_result' => 'Redirect to login',
            'priority_id' => $this->projectA->priorities()->first()->id,
            'assigned_tester_id' => $this->tester1->id,
        ]);

        // Assigned tester can view; unassigned tester2 cannot
        $this->actingAs($this->tester1)->get(route('projects.test-cases.show', [$this->projectA, $tc]))->assertOk();
        $this->actingAs($this->tester2)->get(route('projects.test-cases.show', [$this->projectA, $tc]))->assertForbidden();

        // Cross-project testerB denied and mismatched project/case returns 404
        $this->actingAs($this->testerB)->get(route('projects.test-cases.show', [$this->projectA, $tc]))->assertForbidden();
        $this->actingAs($this->testerB)->get(route('projects.test-cases.show', [$this->projectB, $tc]))->assertNotFound();

        // Super Admin with project.member.manage gets 403 (D-05)
        $this->actingAs($this->admin)->get(route('projects.test-cases.show', [$this->projectA, $tc]))->assertForbidden();
        $this->actingAs($this->admin)->get(route('projects.tickets.test-cases.create', [$this->projectA, $this->ticketA]))->assertForbidden();

        // Assigning outside project rejected
        try {
            app(AssignTestCase::class)->handle($this->manager, $tc, $this->testerB);
            $this->fail('Expected ValidationException when assigning tester outside project.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // QA Tester cannot create test cases
        try {
            app(CreateTestCase::class)->handle($this->tester1, $this->ticketA, [
                'title' => 'Unauthorized',
                'test_steps' => 'Steps',
                'expected_result' => 'Result',
                'priority_id' => $this->projectA->priorities()->first()->id,
            ]);
            $this->fail('Expected AuthorizationException when QA Tester creates test case.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Test case and history cannot be deleted
        try {
            $tc->delete();
            $this->fail('Expected LogicException deleting test case.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $this->expectException(LogicException::class);
        $tc->history()->first()->delete();
    }

    public function test_test_cases_require_approved_ticket_review_status(): void
    {
        $priorityId = $this->projectA->priorities()->first()->id;
        $severityId = $this->projectA->severities()->first()->id;

        $makeTicket = fn (string $title) => app(CreateTicket::class)->handle($this->tester1, $this->projectA, [
            'title' => $title,
            'description' => 'Needs approval before test cases',
            'severity_id' => $severityId,
            'priority_id' => $priorityId,
        ]);

        // 1. pending_review
        $pending = $makeTicket('Pending review ticket');
        $this->assertSame(TicketReviewStatus::PENDING_REVIEW, $pending->review_status);

        // 2. needs_clarification
        $clarification = app(ReviewTicket::class)->handle(
            $this->manager,
            $makeTicket('Clarification ticket'),
            'sent_back',
            'Need reproduction browser details',
        );
        $this->assertSame(TicketReviewStatus::NEEDS_CLARIFICATION, $clarification->review_status);

        // 3. rejected
        $rejected = app(ReviewTicket::class)->handle(
            $this->manager,
            $makeTicket('Rejected ticket'),
            'rejected',
            'Duplicate outside scope',
        );
        $this->assertSame(TicketReviewStatus::REJECTED, $rejected->review_status);

        foreach ([$pending, $clarification, $rejected] as $blockedTicket) {
            $this->assertFalse($this->manager->can('create', [QaTestCase::class, $this->projectA, $blockedTicket]));

            try {
                app(CreateTestCase::class)->handle($this->manager, $blockedTicket, [
                    'title' => 'Should be blocked',
                    'test_steps' => 'Step 1',
                    'expected_result' => 'Expected',
                    'priority_id' => $priorityId,
                ]);
                $this->fail("Expected ValidationException for ticket in {$blockedTicket->review_status->value}");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('ticket', $e->errors());
            }

            // UI on TicketDetail clearly explains why test-case creation is unavailable
            $this->actingAs($this->manager)
                ->get(route('projects.tickets.show', [$this->projectA, $blockedTicket]))
                ->assertOk()
                ->assertSee('Test cases can only be created after this ticket is approved by a QA Manager.')
                ->assertSee($blockedTicket->review_status->label())
                ->assertDontSee('New test case');

            // Direct visit & forged Livewire save on TestCaseForm are both blocked with explanation
            Livewire::actingAs($this->manager)
                ->test(TestCaseForm::class, ['project' => $this->projectA, 'ticket' => $blockedTicket])
                ->assertSee('Test-case creation is unavailable')
                ->assertSee($blockedTicket->review_status->label())
                ->set('title', 'Forged case')
                ->set('testSteps', 'Steps')
                ->set('expectedResult', 'Result')
                ->set('priorityId', (string) $priorityId)
                ->call('save')
                ->assertHasErrors('ticket');

            $this->assertSame(0, $blockedTicket->testCases()->count());
        }

        // Approved ticket succeeds cleanly
        $approved = app(ReviewTicket::class)->handle($this->manager, $pending, 'approved', 'Ready');
        $this->assertTrue($this->manager->can('create', [QaTestCase::class, $this->projectA, $approved]));

        $created = app(CreateTestCase::class)->handle($this->manager, $approved, [
            'title' => 'Allowed after approval',
            'test_steps' => 'Step 1',
            'expected_result' => 'Passes',
            'priority_id' => $priorityId,
        ]);
        $this->assertSame(1, $approved->testCases()->count());
        $this->assertSame($created->id, $approved->testCases()->first()->id);
    }
}

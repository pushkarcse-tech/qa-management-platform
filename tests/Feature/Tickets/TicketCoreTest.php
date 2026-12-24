<?php

namespace Tests\Feature\Tickets;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\Tickets\AddTicketComment;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\PickTicket;
use App\Actions\Tickets\ReassignTicket;
use App\Actions\Tickets\TicketWorkflowActions;
use App\Actions\Tickets\UpdateTicket;
use App\Enums\DefaultRole;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Tickets\TicketStateMachine;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketCoreTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $qa;

    private User $qa2;

    private User $qaHead;

    private User $dev;

    private User $devB;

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

        $qaRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();
        $qaHeadRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $devRole = Role::query()->firstOrCreate(
            ['name' => 'Legacy Workflow Actor', 'guard_name' => 'web', 'project_id' => null],
        );
        $devRole->syncPermissions(['project.view', 'ticket.view', 'ticket.pick', 'ticket.assign', 'ticket.mark_valid', 'ticket.mark_invalid', 'ticket.resolve', 'ticket.comment']);

        $this->qa = User::factory()->create(['is_active' => true]);
        $this->qa2 = User::factory()->create(['is_active' => true]);
        $this->qaHead = User::factory()->create(['is_active' => true]);
        $this->dev = User::factory()->create(['is_active' => true]);
        $this->devB = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->qa, [$qaRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->qa2, [$qaRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->qaHead, [$qaHeadRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->dev, [$devRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectB, $this->devB, [$devRole->id]);
    }

    private function createSampleTicket(Project $project, User $actor, string $title = 'Login button broken'): Ticket
    {
        return app(CreateTicket::class)->handle($actor, $project, [
            'title' => $title,
            'description' => "Steps:\n1. Open login\nExpected: submits\nActual: fails",
            'severity_id' => $project->severities()->first()->id,
            'priority_id' => $project->priorities()->first()->id,
            'environment_id' => $project->environments()->first()->id,
            'build_version' => 'v1.0.0',
        ]);
    }

    public function test_no_draft_status_and_sequential_project_ticket_numbers(): void
    {
        $this->assertNull(TicketStatus::tryFrom('draft'));
        $this->assertSame('picked', TicketStatus::PICKED->value);
        $this->assertFalse(TicketStatus::CLOSED_INVALID->countsInCycleTime());

        $t1 = $this->createSampleTicket($this->projectA, $this->qa, 'First bug');
        $t2 = $this->createSampleTicket($this->projectA, $this->qa, 'Second bug');

        $qaB = User::factory()->create(['is_active' => true]);
        $qaRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();
        app(AddProjectMember::class)->handle($this->admin, $this->projectB, $qaB, [$qaRole->id]);
        $tB = $this->createSampleTicket($this->projectB, $qaB, 'Beta bug');

        $this->assertSame('ALP-1', $t1->code);
        $this->assertSame('ALP-2', $t2->code);
        $this->assertSame('BET-1', $tB->code);
        $this->assertSame(TicketStatus::OPEN, $t1->status);
    }

    public function test_sequential_numbers_cross_project_taxonomy_rejection_and_edit_locking(): void
    {
        $t1 = $this->createSampleTicket($this->projectA, $this->qa, 'First bug');
        $t2 = $this->createSampleTicket($this->projectA, $this->qa, 'Second bug');

        $this->assertSame('ALP-1', $t1->code);
        $this->assertSame('ALP-2', $t2->code);
        $this->assertSame(TicketStatus::OPEN, $t1->status);

        // Cross-project severity rejected
        try {
            app(CreateTicket::class)->handle($this->qa, $this->projectA, [
                'title' => 'Wrong taxonomy',
                'description' => 'Testing',
                'severity_id' => $this->projectB->severities()->first()->id,
                'priority_id' => $this->projectA->priorities()->first()->id,
            ]);
            $this->fail('Expected ValidationException when using another project severity.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('severity_id', $e->errors());
        }

        // Editable while OPEN (D-07)
        $updated = app(UpdateTicket::class)->handle($this->qa, $t1, [
            'title' => 'First bug edited',
            'description' => 'Updated repro',
            'severity_id' => $t1->severity_id,
            'priority_id' => $t1->priority_id,
        ]);
        $this->assertSame('First bug edited', $updated->title);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ticket.updated', 'subject_id' => $t1->id]);

        // Pick transitions OPEN -> PICKED (D-STATE) and locks core edits (D-07)
        $picked = app(PickTicket::class)->handle($this->dev, $updated);
        $this->assertSame(TicketStatus::PICKED, $picked->status);
        $this->assertSame($this->dev->id, $picked->current_assignee_id);
        $this->assertNotNull($picked->picked_at);

        // Duplicate pick rejected
        try {
            app(PickTicket::class)->handle($this->dev, $picked);
            $this->fail('Expected ValidationException on duplicate pick.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Edit page forbidden and Action rejected once development starts (D-07)
        $this->actingAs($this->qa)->get(route('projects.tickets.edit', [$this->projectA, $picked]))->assertForbidden();

        $this->expectException(ValidationException::class);
        app(UpdateTicket::class)->handle($this->qa, $picked, [
            'title' => 'Should fail',
            'description' => 'Locked',
            'severity_id' => $picked->severity_id,
            'priority_id' => $picked->priority_id,
        ]);
    }

    public function test_full_valid_lifecycle_reverification_fail_and_pass(): void
    {
        $ticket = $this->createSampleTicket($this->projectA, $this->qa);
        $workflow = app(TicketWorkflowActions::class);

        $ticket = app(PickTicket::class)->handle($this->dev, $ticket);
        $ticket = $workflow->markValid($this->dev, $ticket, 'Reproduced locally');
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->status);

        // Invalid jump directly from IN_PROGRESS -> CLOSED must fail
        try {
            app(TicketStateMachine::class)->transition($ticket, TicketStatus::CLOSED, $this->dev);
            $this->fail('Expected ValidationException for illegal state jump.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $ticket = $workflow->resolve($this->dev, $ticket, 'Fixed null check', 'v1.0.1');
        $this->assertSame(TicketStatus::RESOLVED, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);

        // QA fail requires mandatory comment
        try {
            $workflow->submitReverification($this->qa, $ticket, false, '');
            $this->fail('Expected ValidationException when failing reverification without comment.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $ticket = $workflow->submitReverification($this->qa, $ticket, false, 'Still reproduces on Safari');
        $this->assertSame(TicketStatus::REOPENED, $ticket->status);
        $this->assertSame(1, $ticket->reopen_count);

        // Resume, resolve, pass -> CLOSED
        $ticket = $workflow->resumeReopened($this->dev, $ticket);
        $ticket = $workflow->resolve($this->dev, $ticket, 'Patched Safari handling', 'v1.0.2');
        $ticket = $workflow->submitReverification($this->qa, $ticket, true, 'Verified fixed');
        $this->assertSame(TicketStatus::CLOSED, $ticket->status);
        $this->assertNotNull($ticket->closed_at);
        $this->assertSame(1, $ticket->reopen_count);
    }

    public function test_invalid_flow_closed_invalid_reopen_d08b_and_reverification_reassignment_d10(): void
    {
        $ticket = $this->createSampleTicket($this->projectA, $this->qa);
        $workflow = app(TicketWorkflowActions::class);

        $ticket = app(PickTicket::class)->handle($this->dev, $ticket);

        // Mark invalid requires mandatory reason
        try {
            $workflow->markInvalid($this->dev, $ticket, '   ');
            $this->fail('Expected ValidationException for missing invalid reason.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $ticket = $workflow->markInvalid($this->dev, $ticket, 'Cannot reproduce; expected behavior');
        $this->assertSame(TicketStatus::INVALID_PENDING_QA_DECISION, $ticket->status);

        // Dev cannot close as invalid
        try {
            $workflow->acceptInvalid($this->dev, $ticket);
            $this->fail('Expected AuthorizationException when dev tries to accept invalid.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // QA Head closes as invalid
        $ticket = $workflow->acceptInvalid($this->qaHead, $ticket, 'Confirmed duplicate/invalid');
        $this->assertSame(TicketStatus::CLOSED_INVALID, $ticket->status);

        // Dev cannot reopen closed_invalid
        try {
            $workflow->reopenClosed($this->dev, $ticket, 'Try reopen');
            $this->fail('Expected AuthorizationException when dev tries to reopen closed_invalid.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // QA Head requires mandatory reason (D-08b)
        try {
            $workflow->reopenClosed($this->qaHead, $ticket, '');
            $this->fail('Expected ValidationException for missing reopen reason.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $ticket = $workflow->reopenClosed($this->qaHead, $ticket, 'New evidence confirms regression');
        $this->assertSame(TicketStatus::REOPENED, $ticket->status);
        $this->assertSame(1, $ticket->reopen_count);

        // D-10 reverification reassignment tests
        $ticket = $workflow->resumeReopened($this->dev, $ticket);
        $ticket = $workflow->resolve($this->dev, $ticket, 'Fixed regression', 'v1.1.0');

        // Reassign outside project rejected
        try {
            $workflow->reassignReverification($this->qaHead, $ticket, $this->devB, 'Testing cross-project');
            $this->fail('Expected ValidationException when reassigning reverification outside project.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Non-QA Head rejected
        try {
            $workflow->reassignReverification($this->qa, $ticket, $this->qa2, 'Unauthorized');
            $this->fail('Expected AuthorizationException when non-QA Head reassigns reverification.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // QA Head reassigns to qa2 within same project with mandatory reason
        $ticket = $workflow->reassignReverification($this->qaHead, $ticket, $this->qa2, 'Original tester on leave');
        $this->assertSame($this->qa2->id, $ticket->current_reverifier_id);
        $this->assertDatabaseHas('ticket_reverifications', [
            'ticket_id' => $ticket->id,
            'original_tester_id' => $this->qa->id,
            'assigned_tester_id' => $this->qa2->id,
            'reassigned_by' => $this->qaHead->id,
            'reassignment_reason' => 'Original tester on leave',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ticket.reverification_reassigned', 'subject_id' => $ticket->id]);

        // Original tester can no longer reverify; new tester passes!
        try {
            $workflow->submitReverification($this->qa, $ticket, true, 'Old tester');
            $this->fail('Expected AuthorizationException for original tester after reassignment.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $ticket = $workflow->submitReverification($this->qa2, $ticket, true, 'New tester verified');
        $this->assertSame(TicketStatus::CLOSED, $ticket->status);
    }

    public function test_project_isolation_d05_boundary_scope_binding_and_immutability(): void
    {
        $ticket = $this->createSampleTicket($this->projectA, $this->qa);

        // Developer sees all tickets in assigned project (D-06)
        $this->actingAs($this->dev)->get(route('projects.tickets.index', $this->projectA))->assertOk()->assertSee($ticket->code);
        $this->actingAs($this->dev)->get(route('projects.tickets.show', [$this->projectA, $ticket]))->assertOk();

        // Super Admin with project.member.manage MUST get 403 on ALL ticket routes (D-05)
        $this->actingAs($this->admin)->get(route('projects.tickets.index', $this->projectA))->assertForbidden();
        $this->actingAs($this->admin)->get(route('projects.tickets.create', $this->projectA))->assertForbidden();
        $this->actingAs($this->admin)->get(route('projects.tickets.show', [$this->projectA, $ticket]))->assertForbidden();
        $this->actingAs($this->admin)->get(route('projects.tickets.edit', [$this->projectA, $ticket]))->assertForbidden();

        // Project B member denied on Project A tickets & mismatched project/ticket URL returns 404
        $this->actingAs($this->devB)->get(route('projects.tickets.index', $this->projectA))->assertForbidden();
        $this->actingAs($this->devB)->get(route('projects.tickets.show', [$this->projectB, $ticket]))->assertNotFound();

        // Primary owner reassignment rejects non-member
        try {
            app(ReassignTicket::class)->handle($this->dev, $ticket, $this->devB, 'Bad handoff');
            $this->fail('Expected ValidationException when assigning non-member.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Comment strips XSS payloads server-side via RichTextSanitizer (D-17) while preserving safe formatting
        $savedComment = app(AddTicketComment::class)->handle($this->qa, $ticket, '<p>Safe <strong>note</strong></p><script>alert("xss")</script>');
        $this->assertStringNotContainsString('<script', $savedComment->body);
        $this->actingAs($this->dev)
            ->get(route('projects.tickets.show', [$this->projectA, $ticket]))
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('alert("xss")', false)
            ->assertSee('<strong>note</strong>', false);

        // Ticket & status history are append-only / non-deletable
        try {
            $ticket->delete();
            $this->fail('Expected LogicException deleting ticket.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $this->expectException(LogicException::class);
        $ticket->statusHistory()->first()->delete();
    }
}

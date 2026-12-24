<?php

namespace Tests\Feature\Tickets;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\ArchiveProject;
use App\Actions\Projects\CreateProject;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\ReviewTestExecution;
use App\Actions\TestCases\SubmitTestExecution;
use App\Actions\Tickets\CompleteTicketTesting;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Actions\Tickets\SubmitTicketForReview;
use App\Enums\DefaultRole;
use App\Enums\TicketReviewStatus;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\TicketApproval;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $manager1;

    private User $manager2;

    private User $tester;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $scope = app(PermissionScopeService::class);
        $admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->project = app(CreateProject::class)->handle($admin, ['name' => 'Alpha', 'code' => 'ALP']);

        $managerRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $this->manager1 = User::factory()->create(['is_active' => true]);
        $this->manager2 = User::factory()->create(['is_active' => true]);
        $this->tester = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($admin, $this->project, $this->manager1, [$managerRole->id]);
        app(AddProjectMember::class)->handle($admin, $this->project, $this->manager2, [$managerRole->id]);
        app(AddProjectMember::class)->handle($admin, $this->project, $this->tester, [$testerRole->id]);
    }

    public function test_review_send_back_resubmit_approve_and_final_completion_history(): void
    {
        $ticket = app(CreateTicket::class)->handle($this->tester, $this->project, [
            'title' => 'Checkout button misaligned',
            'description' => 'Initial report',
            'severity_id' => $this->project->severities()->first()->id,
            'priority_id' => $this->project->priorities()->first()->id,
        ]);

        $this->assertSame(TicketReviewStatus::PENDING_REVIEW, $ticket->review_status);
        $this->assertSame(TicketStatus::OPEN, $ticket->status);

        $review = app(ReviewTicket::class);

        // Mandatory comment for send_back and rejected
        try {
            $review->handle($this->manager1, $ticket, 'sent_back', '');
            $this->fail('Expected ValidationException on send_back without comment.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Send back -> needs_clarification (status stays OPEN, NOT closed_invalid!)
        $ticket = $review->handle($this->manager1, $ticket, 'sent_back', 'Please add browser version');
        $this->assertSame(TicketReviewStatus::NEEDS_CLARIFICATION, $ticket->review_status);
        $this->assertSame(TicketStatus::OPEN, $ticket->status);

        // Creator resubmits -> pending_review
        $ticket = app(SubmitTicketForReview::class)->handle($this->tester, $ticket, 'Added Chrome 131 details');
        $this->assertSame(TicketReviewStatus::PENDING_REVIEW, $ticket->review_status);

        // Cannot complete before approved + accepted test cases
        try {
            app(CompleteTicketTesting::class)->handle($this->manager1, $ticket);
            $this->fail('Expected ValidationException completing unapproved ticket.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Approve
        $ticket = $review->handle($this->manager1, $ticket, 'approved', 'Ready for test cases');
        $this->assertSame(TicketReviewStatus::APPROVED, $ticket->review_status);

        // Create case, execute pass, accept, then final completion
        $tc = app(CreateTestCase::class)->handle($this->manager1, $ticket, [
            'title' => 'Verify button alignment',
            'test_steps' => 'Inspect at 1440px and 390px',
            'expected_result' => 'Aligned cleanly',
            'priority_id' => $this->project->priorities()->first()->id,
            'assigned_tester_id' => $this->tester->id,
        ]);
        $exec = app(SubmitTestExecution::class)->handle($this->tester, $tc, 'pass', 'Verified');
        app(ReviewTestExecution::class)->handle($this->manager1, $exec, true, 'Accepted');

        $closed = app(CompleteTicketTesting::class)->handle($this->manager1, $ticket->fresh(), 'Final sign-off');
        $this->assertSame(TicketStatus::CLOSED, $closed->status);

        // Separate append-only approval records exist (sent_back, approved, final_completion)
        $this->assertSame(3, $closed->approvals()->count());
        $this->assertDatabaseHas('ticket_approvals', [
            'ticket_id' => $closed->id,
            'decision_type' => TicketApproval::TYPE_FINAL_COMPLETION,
            'decision' => TicketApproval::DECISION_APPROVED,
            'actor_id' => $this->manager1->id,
        ]);

        // Approval records are append-only
        $approval = $closed->approvals()->first();
        try {
            $approval->update(['comment' => 'tampered']);
            $this->fail('Expected LogicException mutating approval record.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $this->expectException(LogicException::class);
        $approval->delete();
    }

    public function test_rejection_is_distinct_from_closed_invalid_and_self_approval_is_blocked(): void
    {
        $ticket = app(CreateTicket::class)->handle($this->manager1, $this->project, [
            'title' => 'Manager-created ticket',
            'description' => 'Needs peer review',
            'severity_id' => $this->project->severities()->first()->id,
            'priority_id' => $this->project->priorities()->first()->id,
        ]);

        // Creator manager1 CANNOT approve their own ticket
        $this->assertFalse($this->manager1->can('reviewTicket', $ticket));

        try {
            app(ReviewTicket::class)->handle($this->manager1, $ticket, 'approved', 'Self approve');
            $this->fail('Expected AuthorizationException on self-approval.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Another QA Manager rejects (must NOT become closed_invalid)
        $rejected = app(ReviewTicket::class)->handle($this->manager2, $ticket, 'rejected', 'Out of v1 scope');
        $this->assertSame(TicketReviewStatus::REJECTED, $rejected->review_status);
        $this->assertNotSame(TicketStatus::CLOSED_INVALID, $rejected->status);

        // Approval inbox authorized for QA Managers, 403 for QA Tester
        $this->actingAs($this->manager1)->get(route('approvals.index'))->assertOk();
        $this->actingAs($this->tester)->get(route('approvals.index'))->assertForbidden();
    }

    public function test_approval_inbox_excludes_archived_projects(): void
    {
        $scope = app(PermissionScopeService::class);
        $admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        $archivedProject = app(CreateProject::class)->handle($admin, ['name' => 'Archived Alpha', 'code' => 'ARCA']);
        $managerRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();
        app(AddProjectMember::class)->handle($admin, $archivedProject, $this->manager1, [$managerRole->id]);
        app(AddProjectMember::class)->handle($admin, $archivedProject, $this->tester, [$testerRole->id]);

        $archivedTicket = app(CreateTicket::class)->handle($this->tester, $archivedProject, [
            'title' => 'Should disappear after archive',
            'description' => 'Archived ticket',
            'severity_id' => $archivedProject->severities()->first()->id,
            'priority_id' => $archivedProject->priorities()->first()->id,
        ]);

        app(ArchiveProject::class)->handle($admin, $archivedProject);

        $this->actingAs($this->manager1)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertDontSee($archivedTicket->code);
    }
}

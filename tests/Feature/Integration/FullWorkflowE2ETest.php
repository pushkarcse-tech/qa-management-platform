<?php

namespace Tests\Feature\Integration;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\Projects\RemoveProjectMember;
use App\Actions\Releases\ManageRelease;
use App\Actions\TestCases\AssignTestCase;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\ReviewTestExecution;
use App\Actions\TestCases\SubmitTestExecution;
use App\Actions\Tickets\CompleteTicketTesting;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReassignTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Actions\Tickets\SubmitTicketForReview;
use App\Enums\DefaultRole;
use App\Enums\ReleaseStatus;
use App\Enums\TestCaseStatus;
use App\Enums\TicketStatus;
use App\Livewire\Approvals\ApprovalInbox;
use App\Livewire\TestCases\MyTestCases;
use App\Livewire\Tickets\TicketIndex;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\Analytics\QaAnalyticsService;
use App\Services\Attachments\AttachmentService;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Chat\ProjectChatService;
use App\Services\Releases\ReleaseReadinessService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FullWorkflowE2ETest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $testerA;

    private User $testerB;

    private Project $project;

    private int $testerRoleId;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(RoleAndPermissionSeeder::class);

        $scope = app(PermissionScopeService::class);
        $this->admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($this->admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->project = app(CreateProject::class)->handle($this->admin, ['name' => 'Final QA Platform', 'code' => 'FQP']);

        $mgrRoleId = (int) Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->value('id');
        $this->testerRoleId = (int) Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->value('id');

        $this->manager = User::factory()->create(['is_active' => true]);
        $this->testerA = User::factory()->create(['is_active' => true]);
        $this->testerB = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($this->admin, $this->project, $this->manager, [$mgrRoleId]);
        app(AddProjectMember::class)->handle($this->admin, $this->project, $this->testerA, [$this->testerRoleId]);
        app(AddProjectMember::class)->handle($this->admin, $this->project, $this->testerB, [$this->testerRoleId]);
    }

    public function test_workflows_a_through_f_end_to_end(): void
    {
        $sevId = $this->project->severities()->first()->id;
        $priId = $this->project->priorities()->first()->id;

        // WORKFLOW A & B: Create -> clarification -> resubmit -> approve -> notify
        $t1 = app(CreateTicket::class)->handle($this->testerA, $this->project, [
            'title' => 'Workflow A/B/C Ticket',
            'description' => '<p>Initial <strong>description</strong></p>',
            'severity_id' => $sevId,
            'priority_id' => $priId,
        ]);
        $this->assertTrue(DB::table('notifications')->where('notifiable_id', $this->manager->id)->exists());

        $t1 = app(ReviewTicket::class)->handle($this->manager, $t1, 'sent_back', 'Add device info');
        $this->assertTrue(DB::table('notifications')->where('notifiable_id', $this->testerA->id)->exists());

        $t1 = app(SubmitTicketForReview::class)->handle($this->testerA, $t1, 'Added macOS + Brave');
        $t1 = app(ReviewTicket::class)->handle($this->manager, $t1, 'approved', 'Approved');
        $t1 = app(ReassignTicket::class)->handle($this->manager, $t1, $this->testerA, 'Overall QA lead');

        // WORKFLOW D: 4 cases on t1 (2 Tester A, 2 Tester B) + 1 case on t2 (Tester A)
        $t2 = app(CreateTicket::class)->handle($this->testerB, $this->project, [
            'title' => 'Second Ticket',
            'description' => '<p>Extra case host</p>',
            'severity_id' => $sevId,
            'priority_id' => $priId,
        ]);
        $t2 = app(ReviewTicket::class)->handle($this->manager, $t2, 'approved', 'OK');

        $tc1 = app(CreateTestCase::class)->handle($this->manager, $t1, ['title' => 'Case A1', 'test_steps' => 'S', 'expected_result' => 'E', 'priority_id' => $priId, 'assigned_tester_id' => $this->testerA->id]);
        $tc2 = app(CreateTestCase::class)->handle($this->manager, $t1, ['title' => 'Case A2', 'test_steps' => 'S', 'expected_result' => 'E', 'priority_id' => $priId, 'assigned_tester_id' => $this->testerA->id]);
        $tc3 = app(CreateTestCase::class)->handle($this->manager, $t1, ['title' => 'Case B1', 'test_steps' => 'S', 'expected_result' => 'E', 'priority_id' => $priId, 'assigned_tester_id' => $this->testerB->id]);
        $tc4 = app(CreateTestCase::class)->handle($this->manager, $t1, ['title' => 'Case B2', 'test_steps' => 'S', 'expected_result' => 'E', 'priority_id' => $priId, 'assigned_tester_id' => $this->testerB->id]);
        $tc5 = app(CreateTestCase::class)->handle($this->manager, $t2, ['title' => 'Case A3', 'test_steps' => 'S', 'expected_result' => 'E', 'priority_id' => $priId, 'assigned_tester_id' => $this->testerA->id]);

        // Reassign tc2 from A to B — sibling cases & ticket assignee remain untouched!
        $tc2 = app(AssignTestCase::class)->handle($this->manager, $tc2, $this->testerB, 'Rebalance');
        $this->assertSame($this->testerA->id, $t1->fresh()->current_assignee_id);
        $this->assertSame($this->testerA->id, $tc1->fresh()->assigned_tester_id);
        $this->assertSame($this->testerB->id, $tc2->fresh()->assigned_tester_id);
        $this->assertSame($this->testerA->id, $tc5->fresh()->assigned_tester_id);

        // WORKFLOW C: Fail -> retest requested -> new execution + independent evidence -> accept
        $run1 = app(SubmitTestExecution::class)->handle($this->testerA, $tc1, 'fail', '<p>Failed initially</p>');
        app(AttachmentService::class)->store($this->testerA, $this->project, Attachment::TYPE_TEST_EXECUTION, $run1->id, UploadedFile::fake()->createWithContent('fail1.txt', 'fail'));
        app(ReviewTestExecution::class)->handle($this->manager, $run1, false, 'Please retest');

        $run2 = app(SubmitTestExecution::class)->handle($this->testerA, $tc1->fresh(), 'pass', '<p>Fixed on retest</p>');
        app(AttachmentService::class)->store($this->testerA, $this->project, Attachment::TYPE_TEST_EXECUTION, $run2->id, UploadedFile::fake()->createWithContent('pass2.txt', 'pass'));
        $this->assertCount(1, $run1->attachments);
        $this->assertCount(1, $run2->attachments);
        app(ReviewTestExecution::class)->handle($this->manager, $run2, true, 'Accepted');

        foreach ([[$this->testerB, $tc2], [$this->testerB, $tc3], [$this->testerB, $tc4]] as [$tester, $case]) {
            $ex = app(SubmitTestExecution::class)->handle($tester, $case->fresh(), 'pass', '<p>OK</p>');
            app(ReviewTestExecution::class)->handle($this->manager, $ex, true, 'Accepted');
        }

        $closed = app(CompleteTicketTesting::class)->handle($this->manager, $t1->fresh(), 'All accepted');
        $this->assertSame(TicketStatus::CLOSED, $closed->status);
        $this->assertSame(TestCaseStatus::ACCEPTED, $tc1->fresh()->status);

        // WORKFLOW E: Release lifecycle, readiness, attachment, publish & analytics
        $rel = app(ManageRelease::class)->create($this->manager, $this->project, ['name' => 'GA Release', 'version' => 'v1.0.0']);
        app(ManageRelease::class)->attachTicket($this->manager, $rel, $closed);
        $this->assertSame(100, app(ReleaseReadinessService::class)->calculate($rel)['readinessPercent']);
        app(AttachmentService::class)->store($this->manager, $this->project, Attachment::TYPE_RELEASE, $rel->id, UploadedFile::fake()->createWithContent('notes.txt', 'GA notes'));

        $rel = app(ManageRelease::class)->transitionStatus($this->manager, $rel, ReleaseStatus::PLANNED);
        $rel = app(ManageRelease::class)->transitionStatus($this->manager, $rel, ReleaseStatus::IN_PROGRESS);
        $rel = app(ManageRelease::class)->transitionStatus($this->manager, $rel, ReleaseStatus::READY_FOR_RELEASE);
        $rel = app(ManageRelease::class)->transitionStatus($this->manager, $rel, ReleaseStatus::RELEASED, 'Shipped');
        $this->assertSame(ReleaseStatus::RELEASED, $rel->status);

        $metrics = app(QaAnalyticsService::class)->managerMetrics([$this->project->id]);
        $this->assertSame(2, $metrics['tickets']['total']);
        $this->assertSame(1, $metrics['tickets']['closed']);
        $this->assertSame(5, $metrics['testing']['totalCases']);
        $this->assertSame(1, $metrics['releases']['total']);

        // Search, sort & filter checks on upgraded Livewire listings
        Livewire::actingAs($this->manager)
            ->test(TicketIndex::class, ['project' => $this->project])
            ->set('search', 'Workflow A/B/C')
            ->set('sort', 'code_asc')
            ->assertSee($t1->code)
            ->assertDontSee($t2->code)
            ->call('resetFilters')
            ->assertSee($t2->code);

        Livewire::actingAs($this->testerA)
            ->test(MyTestCases::class)
            ->set('search', 'Case A3')
            ->assertSee($tc5->code)
            ->assertDontSee($tc1->code);

        Livewire::actingAs($this->manager)
            ->test(ApprovalInbox::class)
            ->set('reviewStatusFilter', 'all')
            ->set('search', $t1->code)
            ->assertSee($t1->code)
            ->assertDontSee($t2->code);

        // WORKFLOW F: Chat & membership removal/rejoin boundary
        $chat = app(ProjectChatService::class);
        $chat->sendMessage($this->testerA, $this->project, 'Before removal');
        $memberA = ProjectMember::query()->where('project_id', $this->project->id)->where('user_id', $this->testerA->id)->firstOrFail();
        app(RemoveProjectMember::class)->handle($this->admin, $this->project, $memberA);

        $this->actingAs($this->testerA)->get(route('projects.show', $this->project))->assertForbidden();
        $this->actingAs($this->testerA)->get(route('projects.chat', $this->project))->assertForbidden();

        $revoked = false;
        try {
            $chat->messagesFor($this->testerA, $this->project);
        } catch (AuthorizationException) {
            $revoked = true;
        }
        $this->assertTrue($revoked);

        $chat->sendMessage($this->manager, $this->project, 'Hidden while A removed');
        app(AddProjectMember::class)->handle($this->admin, $this->project, $this->testerA, [$this->testerRoleId]);

        $this->assertCount(0, $chat->messagesFor($this->testerA, $this->project));
    }
}

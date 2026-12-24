<?php

namespace Tests\Feature\Releases;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\Releases\ManageRelease;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\ReviewTestExecution;
use App\Actions\TestCases\SubmitTestExecution;
use App\Actions\Tickets\CompleteTicketTesting;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Enums\DefaultRole;
use App\Enums\ReleaseStatus;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\Release;
use App\Models\User;
use App\Services\Attachments\AttachmentService;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Releases\ReleaseReadinessService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReleaseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $tester;

    private Project $projectA;

    private Project $projectB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(RoleAndPermissionSeeder::class);

        $scope = app(PermissionScopeService::class);
        $this->admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($this->admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->projectA = app(CreateProject::class)->handle($this->admin, ['name' => 'Alpha', 'code' => 'ALP']);
        $this->projectB = app(CreateProject::class)->handle($this->admin, ['name' => 'Beta', 'code' => 'BET']);

        $mgrRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $this->manager = User::factory()->create(['is_active' => true]);
        $this->tester = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->manager, [$mgrRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->tester, [$testerRole->id]);
    }

    public function test_release_lifecycle_readiness_associations_attachments_and_security(): void
    {
        $action = app(ManageRelease::class);

        // Create release v1.0.0 in projectA; same version allowed in projectB (scoped uniqueness!)
        $relA = $action->create($this->manager, $this->projectA, [
            'name' => 'Initial QA Release',
            'version' => 'v1.0.0',
            'description' => '<p>First release</p><script>alert(1)</script>',
            'planned_release_date' => '2027-01-15',
        ]);
        $this->assertSame(ReleaseStatus::DRAFT, $relA->status);
        $this->assertStringNotContainsString('<script', (string) $relA->description);

        // Duplicate version in SAME project rejected
        try {
            $action->create($this->manager, $this->projectA, ['name' => 'Dup', 'version' => 'v1.0.0']);
            $this->fail('Expected ValidationException on duplicate version.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Cross-project ticket association rejected
        $otherTicket = app(CreateTicket::class)->handle(
            tap(User::factory()->create(['is_active' => true]), fn (User $u) => app(AddProjectMember::class)->handle(
                $this->admin,
                $this->projectB,
                $u,
                [Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->value('id')],
            )),
            $this->projectB,
            [
                'title' => 'Beta bug',
                'description' => 'Wrong project',
                'severity_id' => $this->projectB->severities()->first()->id,
                'priority_id' => $this->projectB->priorities()->first()->id,
            ],
        );

        try {
            $action->attachTicket($this->manager, $relA, $otherTicket);
            $this->fail('Expected ValidationException on cross-project ticket association.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Attach ticket from SAME project & check readiness
        $ticket = app(CreateTicket::class)->handle($this->tester, $this->projectA, [
            'title' => 'Release ticket',
            'description' => 'Included in v1.0.0',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);
        $action->attachTicket($this->manager, $relA, $ticket);

        $readiness = app(ReleaseReadinessService::class)->calculate($relA);
        $this->assertSame(1, $readiness['total']);
        $this->assertSame(1, $readiness['pendingReview']);
        $this->assertSame(0, $readiness['readinessPercent']);

        // Approve, test, accept, close ticket -> readiness becomes 100%
        $ticket = app(ReviewTicket::class)->handle($this->manager, $ticket, 'approved', 'OK');
        $tc = app(CreateTestCase::class)->handle($this->manager, $ticket, [
            'title' => 'Verify fix',
            'test_steps' => 'Step',
            'expected_result' => 'OK',
            'priority_id' => $this->projectA->priorities()->first()->id,
            'assigned_tester_id' => $this->tester->id,
        ]);
        $exec = app(SubmitTestExecution::class)->handle($this->tester, $tc, 'pass', 'Verified');
        app(ReviewTestExecution::class)->handle($this->manager, $exec, true, 'Accepted');
        app(CompleteTicketTesting::class)->handle($this->manager, $ticket->fresh(), 'Closed');

        $this->assertSame(100, app(ReleaseReadinessService::class)->calculate($relA)['readinessPercent']);

        // Release attachments reuse Batch 5 service (10 files, 25 MB)
        $att = app(AttachmentService::class)->store(
            $this->manager,
            $this->projectA,
            Attachment::TYPE_RELEASE,
            $relA->id,
            UploadedFile::fake()->createWithContent('release-notes.txt', 'v1.0.0 release notes'),
        );
        $this->actingAs($this->tester)->get(route('attachments.download', $att))->assertOk();
        $this->actingAs($this->admin)->get(route('attachments.download', $att))->assertForbidden();

        // Invalid jump Draft -> Released blocked
        try {
            $action->transitionStatus($this->manager, $relA, ReleaseStatus::RELEASED);
            $this->fail('Expected ValidationException skipping lifecycle stages.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Tester cannot create or transition releases
        try {
            $action->transitionStatus($this->tester, $relA, ReleaseStatus::PLANNED);
            $this->fail('Expected AuthorizationException for QA Tester transitioning release.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Valid path: Draft -> Planned -> In Progress -> Ready for Release -> Released
        $relA = $action->transitionStatus($this->manager, $relA, ReleaseStatus::PLANNED);
        $relA = $action->transitionStatus($this->manager, $relA, ReleaseStatus::IN_PROGRESS);
        $relA = $action->transitionStatus($this->manager, $relA, ReleaseStatus::READY_FOR_RELEASE);
        $relA = $action->transitionStatus($this->manager, $relA, ReleaseStatus::RELEASED, 'Shipped!');

        $this->assertSame(ReleaseStatus::RELEASED, $relA->status);
        $this->assertNotNull($relA->actual_release_date);
        $this->assertSame($this->manager->id, $relA->published_by);

        // Released release is locked from edits
        try {
            $action->update($this->manager, $relA, ['name' => 'Tamper', 'version' => 'v1.0.0']);
            $this->fail('Expected ValidationException editing released release.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // D-05: Super Admin gets 403 on release UI
        $this->actingAs($this->admin)->get(route('projects.releases.index', $this->projectA))->assertForbidden();
        $this->actingAs($this->tester)->get(route('projects.releases.show', [$this->projectA, $relA]))->assertOk();

        // Non-deletable history
        $this->expectException(LogicException::class);
        $relA->delete();
    }
}

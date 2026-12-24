<?php

namespace Tests\Feature\TestCases;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\ReviewTestExecution;
use App\Actions\TestCases\SubmitTestExecution;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Enums\DefaultRole;
use App\Enums\TestCaseStatus;
use App\Enums\TestExecutionResult;
use App\Enums\TestExecutionReviewStatus;
use App\Models\Project;
use App\Models\TestCase as QaTestCase;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TestExecutionTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $tester1;

    private User $tester2;

    private Project $project;

    private QaTestCase $testCase;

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

        $this->manager = User::factory()->create(['is_active' => true]);
        $this->tester1 = User::factory()->create(['is_active' => true]);
        $this->tester2 = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($admin, $this->project, $this->manager, [$managerRole->id]);
        app(AddProjectMember::class)->handle($admin, $this->project, $this->tester1, [$testerRole->id]);
        app(AddProjectMember::class)->handle($admin, $this->project, $this->tester2, [$testerRole->id]);

        $ticket = app(CreateTicket::class)->handle($this->tester1, $this->project, [
            'title' => 'Search timeout',
            'description' => 'Query times out on large input',
            'severity_id' => $this->project->severities()->first()->id,
            'priority_id' => $this->project->priorities()->first()->id,
        ]);
        $ticket = app(ReviewTicket::class)->handle($this->manager, $ticket, 'approved', 'Approved for execution testing');

        $this->testCase = app(CreateTestCase::class)->handle($this->manager, $ticket, [
            'title' => 'Search with 1000 rows',
            'test_steps' => 'Enter term and submit',
            'expected_result' => 'Returns under 2 seconds',
            'priority_id' => $this->project->priorities()->first()->id,
            'assigned_tester_id' => $this->tester1->id,
        ]);
    }

    public function test_execution_history_is_preserved_and_review_workflow_works(): void
    {
        $submit = app(SubmitTestExecution::class);
        $review = app(ReviewTestExecution::class);

        // Fail requires mandatory observations
        try {
            $submit->handle($this->tester1, $this->testCase, 'fail', '');
            $this->fail('Expected ValidationException when failing without observations.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Run #1: Fail
        $exec1 = $submit->handle($this->tester1, $this->testCase, 'fail', 'Timed out after 5s');
        $this->assertSame(1, $exec1->execution_no);
        $this->assertSame(TestExecutionResult::FAIL, $exec1->result);
        $this->assertSame(TestCaseStatus::FAILED, $this->testCase->fresh()->status);

        // Request retest requires mandatory comment
        try {
            $review->handle($this->manager, $exec1, false, '');
            $this->fail('Expected ValidationException when requesting retest without comment.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $exec1 = $review->handle($this->manager, $exec1, false, 'Retest on build 1.2');
        $this->assertSame(TestExecutionReviewStatus::RETEST_REQUESTED, $exec1->review_status);
        $this->assertSame(TestCaseStatus::ASSIGNED, $this->testCase->fresh()->status);

        // Run #2: Pass (does NOT overwrite run #1)
        $exec2 = $submit->handle($this->tester1, $this->testCase->fresh(), 'pass', 'Returned in 0.4s');
        $this->assertSame(2, $exec2->execution_no);
        $this->assertSame(2, $this->testCase->executions()->count());
        $this->assertSame(TestExecutionResult::FAIL, $exec1->fresh()->result);

        // Accept Run #2 -> TestCase becomes ACCEPTED
        $exec2 = $review->handle($this->manager, $exec2, true, 'Looks great');
        $this->assertSame(TestExecutionReviewStatus::ACCEPTED, $exec2->review_status);
        $this->assertSame(TestCaseStatus::ACCEPTED, $this->testCase->fresh()->status);

        // Cannot delete execution records
        $this->expectException(LogicException::class);
        $exec1->delete();
    }

    public function test_unassigned_tester_cannot_execute_and_self_approval_is_strictly_blocked(): void
    {
        // Unassigned tester2 cannot execute tester1's case
        try {
            app(SubmitTestExecution::class)->handle($this->tester2, $this->testCase, 'pass', 'Sneaky');
            $this->fail('Expected AuthorizationException when another tester executes.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Manager executes a case assigned to themselves -> MUST NOT approve their own execution!
        $selfCase = app(CreateTestCase::class)->handle($this->manager, $this->testCase->ticket, [
            'title' => 'Self-run case',
            'test_steps' => 'Step 1',
            'expected_result' => 'OK',
            'priority_id' => $this->project->priorities()->first()->id,
            'assigned_tester_id' => $this->manager->id,
        ]);

        $selfExec = app(SubmitTestExecution::class)->handle($this->manager, $selfCase, 'pass', 'Ran myself');

        $this->assertFalse($this->manager->can('review', $selfExec));

        $this->expectException(AuthorizationException::class);
        app(ReviewTestExecution::class)->handle($this->manager, $selfExec, true, 'Self approving');
    }
}

<?php

namespace Tests\Feature\Analytics;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\Releases\ManageRelease;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\SubmitTestExecution;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Enums\DefaultRole;
use App\Models\Project;
use App\Models\User;
use App\Services\Analytics\QaAnalyticsService;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AnalyticsAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_metrics_scope_isolation_and_audited_csv_exports(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $scope = app(PermissionScopeService::class);
        $admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        /** @var Project $projectA */
        $projectA = app(CreateProject::class)->handle($admin, ['name' => 'Alpha', 'code' => 'ALP']);
        /** @var Project $projectB */
        $projectB = app(CreateProject::class)->handle($admin, ['name' => 'Beta', 'code' => 'BET']);

        $mgrRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $managerA = User::factory()->create(['is_active' => true]);
        $testerA = User::factory()->create(['is_active' => true]);
        $testerB = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($admin, $projectA, $managerA, [$mgrRole->id]);
        app(AddProjectMember::class)->handle($admin, $projectA, $testerA, [$testerRole->id]);
        app(AddProjectMember::class)->handle($admin, $projectB, $testerB, [$testerRole->id]);

        // Seed real records in Project A (including formula-injection payload in ticket title!)
        $ticket = app(CreateTicket::class)->handle($testerA, $projectA, [
            'title' => '=CMD("evil") login bug',
            'description' => 'Check formula export defense',
            'severity_id' => $projectA->severities()->first()->id,
            'priority_id' => $projectA->priorities()->first()->id,
        ]);
        $ticket = app(ReviewTicket::class)->handle($managerA, $ticket, 'approved', 'OK');

        $tc1 = app(CreateTestCase::class)->handle($managerA, $ticket, [
            'title' => 'Case 1',
            'test_steps' => 'Step',
            'expected_result' => 'OK',
            'priority_id' => $projectA->priorities()->first()->id,
            'assigned_tester_id' => $testerA->id,
        ]);
        $tc2 = app(CreateTestCase::class)->handle($managerA, $ticket, [
            'title' => 'Case 2',
            'test_steps' => 'Step',
            'expected_result' => 'OK',
            'priority_id' => $projectA->priorities()->first()->id,
            'assigned_tester_id' => $testerA->id,
        ]);

        // 1 Fail + 1 Pass execution -> 50% pass rate, 2 distinct cases (no double count!)
        app(SubmitTestExecution::class)->handle($testerA, $tc1, 'fail', 'Failed run');
        app(SubmitTestExecution::class)->handle($testerA, $tc2, 'pass', 'Passed run');

        app(ManageRelease::class)->create($managerA, $projectA, ['name' => 'R1', 'version' => 'v1.0.0']);

        // Unrelated ticket in Project B MUST NOT leak into managerA analytics or export
        app(CreateTicket::class)->handle($testerB, $projectB, [
            'title' => 'Secret Beta bug',
            'description' => 'Must not leak',
            'severity_id' => $projectB->severities()->first()->id,
            'priority_id' => $projectB->priorities()->first()->id,
        ]);

        $analytics = app(QaAnalyticsService::class);
        $metrics = $analytics->managerMetrics([$projectA->id]);

        $this->assertSame(1, $metrics['tickets']['total']);
        $this->assertSame(2, $metrics['testing']['totalCases']);
        $this->assertSame(2, $metrics['testing']['totalRuns']);
        $this->assertSame(50.0, $metrics['quality']['passRate']);
        $this->assertSame(2, $metrics['workload'][0]['assigned']);

        // D-05: Super Admin gets 403 on analytics & export
        $this->actingAs($admin)->get(route('analytics.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('analytics.export', 'tickets'))->assertForbidden();

        // QA Tester sees tester view (NOT QA Manager analytics or CSV export)
        $this->actingAs($testerA)->get(route('analytics.index'))->assertOk()->assertSee('My Recent Executions');
        $this->actingAs($testerA)->get(route('analytics.export', 'tickets'))->assertForbidden();

        // QA Manager cannot export unauthorized Project B via query manipulation
        $this->actingAs($managerA)->get(route('analytics.export', ['report' => 'tickets', 'project' => $projectB->id]))->assertForbidden();

        // QA Manager exports Project A CSV cleanly with formula neutralization & audit log
        $response = $this->actingAs($managerA)->get(route('analytics.export', ['report' => 'tickets', 'project' => $projectA->id]));
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=CMD(\"\"evil\"\") login bug", $csv);
        $this->assertStringNotContainsString('Secret Beta bug', $csv);
        $this->assertDatabaseHas('audit_logs', ['action' => 'analytics.exported', 'actor_id' => $managerA->id]);

        // Executions, workload, releases exports all work
        foreach (['executions', 'workload', 'releases'] as $report) {
            $this->actingAs($managerA)->get(route('analytics.export', ['report' => $report, 'project' => $projectA->id]))->assertOk();
        }
    }
}

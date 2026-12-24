<?php

namespace App\Services\Analytics;

use App\Enums\PermissionKey;
use App\Enums\ReleaseStatus;
use App\Enums\TestCaseStatus;
use App\Enums\TestExecutionResult;
use App\Enums\TestExecutionReviewStatus;
use App\Enums\TicketReviewStatus;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Release;
use App\Models\TestCase;
use App\Models\TestExecution;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pure SQL-aggregated QA analytics service.
 *
 * - Strictly scoped to active projects where the actor holds required permissions.
 * - Zero `D-05` Super Admin bypass for analytics content.
 * - Avoids double-counting executions, distinguishes tickets / test cases / executions.
 * - Uses UTC for DB range queries and `Asia/Kolkata` for date boundary interpretation/display.
 */
final class QaAnalyticsService
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    /**
     * @return array{managerProjects: Collection<int, Project>, testerProjects: Collection<int, Project>, exportProjectIds: list<int>}
     */
    public function authorizedScopes(User $user): array
    {
        $memberProjects = Project::query()
            ->whereHas('members', fn ($q) => $q
                ->where('user_id', $user->getKey())
                ->where('status', ProjectMember::STATUS_ACTIVE))
            ->orderBy('name')
            ->get();

        $managerProjects = $memberProjects->filter(
            fn (Project $p): bool => $this->scopeService->hasActiveProjectPermission($user, $p, PermissionKey::DASHBOARD_VIEW)
        )->values();

        $testerProjects = $memberProjects->filter(
            fn (Project $p): bool => $this->scopeService->hasActiveProjectPermission($user, $p, PermissionKey::TEST_EXECUTION_CREATE)
        )->values();

        $exportProjectIds = $memberProjects->filter(
            fn (Project $p): bool => $this->scopeService->hasActiveProjectPermission($user, $p, PermissionKey::DASHBOARD_EXPORT)
        )->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();

        return [
            'managerProjects' => $managerProjects,
            'testerProjects' => $testerProjects,
            'exportProjectIds' => $exportProjectIds,
        ];
    }

    /**
     * @param  list<int>  $projectIds
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    public function managerMetrics(array $projectIds, array $filters = []): array
    {
        if ($projectIds === []) {
            return $this->emptyManagerMetrics();
        }

        $dateFrom = $this->utcStart($filters['date_from'] ?? '');
        $dateTo = $this->utcEnd($filters['date_to'] ?? '');
        $severityId = ($filters['severity_id'] ?? '') !== '' ? (int) $filters['severity_id'] : null;
        $priorityId = ($filters['priority_id'] ?? '') !== '' ? (int) $filters['priority_id'] : null;
        $releaseId = ($filters['release_id'] ?? '') !== '' ? (int) $filters['release_id'] : null;
        $testerId = ($filters['tester_id'] ?? '') !== '' ? (int) $filters['tester_id'] : null;

        $ticketQuery = Ticket::query()->whereIn('tickets.project_id', $projectIds);
        if ($dateFrom) {
            $ticketQuery->where('tickets.created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $ticketQuery->where('tickets.created_at', '<=', $dateTo);
        }
        if ($severityId) {
            $ticketQuery->where('tickets.severity_id', $severityId);
        }
        if ($priorityId) {
            $ticketQuery->where('tickets.priority_id', $priorityId);
        }
        if ($releaseId) {
            $ticketQuery->whereExists(function ($sub) use ($releaseId): void {
                $sub->selectRaw('1')
                    ->from('release_tickets')
                    ->whereColumn('release_tickets.ticket_id', 'tickets.id')
                    ->where('release_tickets.release_id', $releaseId);
            });
        }
        if ($testerId) {
            $ticketQuery->where('tickets.current_assignee_id', $testerId);
        }

        $statusRows = (clone $ticketQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(static fn ($v): int => (int) $v)
            ->all();

        $reviewRows = (clone $ticketQuery)
            ->selectRaw('review_status, COUNT(*) as aggregate')
            ->groupBy('review_status')
            ->pluck('aggregate', 'review_status')
            ->map(static fn ($v): int => (int) $v)
            ->all();

        $severityRows = (clone $ticketQuery)
            ->leftJoin('project_severities', 'project_severities.id', '=', 'tickets.severity_id')
            ->selectRaw("COALESCE(project_severities.name, 'Unknown') as label, COUNT(*) as aggregate")
            ->groupBy('project_severities.name')
            ->orderByDesc('aggregate')
            ->get()
            ->map(static fn ($r): array => ['label' => (string) $r->label, 'count' => (int) $r->aggregate])
            ->all();

        $priorityRows = (clone $ticketQuery)
            ->leftJoin('project_priorities', 'project_priorities.id', '=', 'tickets.priority_id')
            ->selectRaw("COALESCE(project_priorities.name, 'Unknown') as label, COUNT(*) as aggregate")
            ->groupBy('project_priorities.name')
            ->orderByDesc('aggregate')
            ->get()
            ->map(static fn ($r): array => ['label' => (string) $r->label, 'count' => (int) $r->aggregate])
            ->all();

        $totalTickets = array_sum($statusRows);
        $closed = $statusRows[TicketStatus::CLOSED->value] ?? 0;
        $closedInvalid = $statusRows[TicketStatus::CLOSED_INVALID->value] ?? 0;
        $openTickets = $totalTickets - $closed - $closedInvalid;

        // Test case metrics (separate from executions!)
        $caseQuery = TestCase::query()->whereIn('test_cases.project_id', $projectIds);
        if ($testerId) {
            $caseQuery->where('test_cases.assigned_tester_id', $testerId);
        }
        if ($releaseId) {
            $caseQuery->whereExists(function ($sub) use ($releaseId): void {
                $sub->selectRaw('1')
                    ->from('release_tickets')
                    ->whereColumn('release_tickets.ticket_id', 'test_cases.ticket_id')
                    ->where('release_tickets.release_id', $releaseId);
            });
        }

        $totalCases = (clone $caseQuery)->count();
        $assignedCases = (clone $caseQuery)->whereNotNull('assigned_tester_id')->count();
        $unassignedCases = $totalCases - $assignedCases;

        // Test execution metrics (every historical execution counted once)
        $execQuery = TestExecution::query()->whereIn('test_executions.project_id', $projectIds);
        if ($dateFrom) {
            $execQuery->where('test_executions.executed_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $execQuery->where('test_executions.executed_at', '<=', $dateTo);
        }
        if ($testerId) {
            $execQuery->where('test_executions.executed_by', $testerId);
        }

        $execResultRows = (clone $execQuery)
            ->selectRaw('result, COUNT(*) as aggregate')
            ->groupBy('result')
            ->pluck('aggregate', 'result')
            ->map(static fn ($v): int => (int) $v)
            ->all();

        $execReviewRows = (clone $execQuery)
            ->selectRaw('review_status, COUNT(*) as aggregate')
            ->groupBy('review_status')
            ->pluck('aggregate', 'review_status')
            ->map(static fn ($v): int => (int) $v)
            ->all();

        $totalRuns = array_sum($execResultRows);
        $passed = $execResultRows[TestExecutionResult::PASS->value] ?? 0;
        $failed = $execResultRows[TestExecutionResult::FAIL->value] ?? 0;
        $blocked = $execResultRows[TestExecutionResult::BLOCKED->value] ?? 0;

        // Many-to-one tester workload aggregated in SQL
        $workloadRows = DB::table('test_cases')
            ->join('users', 'users.id', '=', 'test_cases.assigned_tester_id')
            ->whereIn('test_cases.project_id', $projectIds)
            ->when($testerId !== null, fn ($q) => $q->where('test_cases.assigned_tester_id', $testerId))
            ->selectRaw('
                users.id as user_id,
                users.name as name,
                users.email as email,
                COUNT(test_cases.id) as total_cases,
                SUM(CASE WHEN test_cases.status IN (?, ?) THEN 1 ELSE 0 END) as pending_cases,
                SUM(CASE WHEN test_cases.status = ? THEN 1 ELSE 0 END) as in_review_cases,
                SUM(CASE WHEN test_cases.status = ? THEN 1 ELSE 0 END) as accepted_cases
            ', [
                TestCaseStatus::ASSIGNED->value,
                TestCaseStatus::READY->value,
                TestCaseStatus::PASSED->value,
                TestCaseStatus::ACCEPTED->value,
            ])
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('total_cases')
            ->get()
            ->map(static function ($r) use ($projectIds): array {
                $retests = TestExecution::query()
                    ->whereIn('project_id', $projectIds)
                    ->where('executed_by', $r->user_id)
                    ->where('review_status', TestExecutionReviewStatus::RETEST_REQUESTED->value)
                    ->count();

                return [
                    'user_id' => (int) $r->user_id,
                    'name' => (string) $r->name,
                    'email' => (string) $r->email,
                    'assigned' => (int) $r->total_cases,
                    'pending' => (int) $r->pending_cases,
                    'in_review' => (int) $r->in_review_cases,
                    'accepted' => (int) $r->accepted_cases,
                    'retests' => $retests,
                ];
            })
            ->all();

        // Release metrics
        $releaseStatusRows = Release::query()
            ->whereIn('project_id', $projectIds)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(static fn ($v): int => (int) $v)
            ->all();

        $upcomingReleases = Release::query()
            ->with('project')
            ->withCount([
                'tickets as unresolved_tickets_count' => fn ($q) => $q->whereNotIn('tickets.status', [
                    TicketStatus::CLOSED->value,
                    TicketStatus::CLOSED_INVALID->value,
                ]),
                'tickets',
            ])
            ->whereIn('project_id', $projectIds)
            ->whereNotIn('status', [ReleaseStatus::RELEASED->value, ReleaseStatus::CANCELLED->value])
            ->orderBy('planned_release_date')
            ->limit(6)
            ->get();

        // Quality trend over last 7 days (execution outcomes grouped by day in UTC->IST)
        $trend = (clone $execQuery)
            ->where('executed_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(executed_at) as day, COUNT(*) as total, SUM(CASE WHEN result = ? THEN 1 ELSE 0 END) as passed, SUM(CASE WHEN result = ? THEN 1 ELSE 0 END) as failed', [
                TestExecutionResult::PASS->value,
                TestExecutionResult::FAIL->value,
            ])
            ->groupBy(DB::raw('DATE(executed_at)'))
            ->orderBy('day')
            ->get()
            ->map(static fn ($r): array => [
                'day' => (string) $r->day,
                'total' => (int) $r->total,
                'passed' => (int) $r->passed,
                'failed' => (int) $r->failed,
            ])
            ->all();

        return [
            'tickets' => [
                'total' => $totalTickets,
                'open' => max(0, $openTickets),
                'pendingReview' => $reviewRows[TicketReviewStatus::PENDING_REVIEW->value] ?? 0,
                'approved' => $reviewRows[TicketReviewStatus::APPROVED->value] ?? 0,
                'rejectedOrClarify' => ($reviewRows[TicketReviewStatus::REJECTED->value] ?? 0) + ($reviewRows[TicketReviewStatus::NEEDS_CLARIFICATION->value] ?? 0),
                'closed' => $closed,
                'closedInvalid' => $closedInvalid,
                'byStatus' => collect($statusRows)->map(static fn ($c, $s) => [
                    'label' => TicketStatus::tryFrom($s)?->label() ?? $s,
                    'count' => $c,
                ])->values()->all(),
                'bySeverity' => $severityRows,
                'byPriority' => $priorityRows,
            ],
            'testing' => [
                'totalCases' => $totalCases,
                'assignedCases' => $assignedCases,
                'unassignedCases' => $unassignedCases,
                'pendingExecutions' => $execReviewRows[TestExecutionReviewStatus::PENDING->value] ?? 0,
                'passed' => $passed,
                'failed' => $failed,
                'blocked' => $blocked,
                'totalRuns' => $totalRuns,
                'retestRequests' => $execReviewRows[TestExecutionReviewStatus::RETEST_REQUESTED->value] ?? 0,
                'accepted' => $execReviewRows[TestExecutionReviewStatus::ACCEPTED->value] ?? 0,
            ],
            'quality' => [
                'passRate' => $totalRuns > 0 ? round(($passed / $totalRuns) * 100, 1) : 0.0,
                'failRate' => $totalRuns > 0 ? round(($failed / $totalRuns) * 100, 1) : 0.0,
                'blockedRate' => $totalRuns > 0 ? round(($blocked / $totalRuns) * 100, 1) : 0.0,
                'trend' => $trend,
            ],
            'workload' => $workloadRows,
            'releases' => [
                'total' => array_sum($releaseStatusRows),
                'byStatus' => collect($releaseStatusRows)->map(static fn ($c, $s) => [
                    'label' => ReleaseStatus::tryFrom($s)?->label() ?? $s,
                    'count' => $c,
                ])->values()->all(),
                'upcoming' => $upcomingReleases,
            ],
        ];
    }

    /**
     * @param  list<int>  $projectIds
     * @return array<string, mixed>
     */
    public function testerMetrics(User $user, array $projectIds): array
    {
        if ($projectIds === []) {
            return [
                'assignedTickets' => 0,
                'assignedCases' => 0,
                'pendingExecutions' => 0,
                'completedExecutions' => 0,
                'retestRequests' => 0,
                'passed' => 0,
                'failed' => 0,
                'blocked' => 0,
                'recentRuns' => collect(),
                'upcomingReleases' => collect(),
            ];
        }

        $uid = (int) $user->getKey();
        $myCases = TestCase::query()->whereIn('project_id', $projectIds)->where('assigned_tester_id', $uid);
        $myExecs = TestExecution::query()->whereIn('project_id', $projectIds)->where('executed_by', $uid);

        $results = (clone $myExecs)
            ->selectRaw('result, COUNT(*) as aggregate')
            ->groupBy('result')
            ->pluck('aggregate', 'result')
            ->map(static fn ($v): int => (int) $v)
            ->all();

        return [
            'assignedTickets' => Ticket::query()
                ->whereIn('project_id', $projectIds)
                ->where('current_assignee_id', $uid)
                ->whereNotIn('status', [TicketStatus::CLOSED->value, TicketStatus::CLOSED_INVALID->value])
                ->count(),
            'assignedCases' => (clone $myCases)->count(),
            'pendingExecutions' => (clone $myCases)->whereIn('status', [TestCaseStatus::ASSIGNED->value, TestCaseStatus::READY->value])->count(),
            'completedExecutions' => (clone $myExecs)->count(),
            'retestRequests' => (clone $myExecs)->where('review_status', TestExecutionReviewStatus::RETEST_REQUESTED->value)->count(),
            'passed' => $results[TestExecutionResult::PASS->value] ?? 0,
            'failed' => $results[TestExecutionResult::FAIL->value] ?? 0,
            'blocked' => $results[TestExecutionResult::BLOCKED->value] ?? 0,
            'recentRuns' => (clone $myExecs)
                ->with(['testCase', 'project'])
                ->orderByDesc('executed_at')
                ->limit(8)
                ->get(),
            'upcomingReleases' => Release::query()
                ->with('project')
                ->whereIn('project_id', $projectIds)
                ->whereNotIn('status', [ReleaseStatus::RELEASED->value, ReleaseStatus::CANCELLED->value])
                ->orderBy('planned_release_date')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyManagerMetrics(): array
    {
        return [
            'tickets' => ['total' => 0, 'open' => 0, 'pendingReview' => 0, 'approved' => 0, 'rejectedOrClarify' => 0, 'closed' => 0, 'closedInvalid' => 0, 'byStatus' => [], 'bySeverity' => [], 'byPriority' => []],
            'testing' => ['totalCases' => 0, 'assignedCases' => 0, 'unassignedCases' => 0, 'pendingExecutions' => 0, 'passed' => 0, 'failed' => 0, 'blocked' => 0, 'totalRuns' => 0, 'retestRequests' => 0, 'accepted' => 0],
            'quality' => ['passRate' => 0.0, 'failRate' => 0.0, 'blockedRate' => 0.0, 'trend' => []],
            'workload' => [],
            'releases' => ['total' => 0, 'byStatus' => [], 'upcoming' => collect()],
        ];
    }

    private function utcStart(string $date): ?Carbon
    {
        if (trim($date) === '') {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', trim($date), 'Asia/Kolkata')->startOfDay()->utc();
    }

    private function utcEnd(string $date): ?Carbon
    {
        if (trim($date) === '') {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', trim($date), 'Asia/Kolkata')->endOfDay()->utc();
    }
}

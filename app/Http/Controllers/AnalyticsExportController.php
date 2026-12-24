<?php

namespace App\Http\Controllers;

use App\Enums\TestCaseStatus;
use App\Enums\TestExecutionReviewStatus;
use App\Models\Release;
use App\Models\TestExecution;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Analytics\QaAnalyticsService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authorized, audited, streaming CSV exports (D-21).
 * Protects against CSV formula injection by prefixing risky leading chars with `'`.
 */
final class AnalyticsExportController extends Controller
{
    public function __invoke(Request $request, string $report, QaAnalyticsService $analytics, AuditLogger $auditLogger): StreamedResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        $scopes = $analytics->authorizedScopes($actor);
        $allowedProjectIds = $scopes['exportProjectIds'];

        abort_if($allowedProjectIds === [], 403, 'You do not have export permission in any active project.');

        $requestedProject = $request->query('project');
        if ($requestedProject !== null && $requestedProject !== '') {
            $projectId = (int) $requestedProject;
            abort_unless(in_array($projectId, $allowedProjectIds, true), 403, 'Unauthorized project export requested.');
            $projectIds = [$projectId];
        } else {
            $projectIds = $allowedProjectIds;
        }

        abort_unless(in_array($report, ['tickets', 'executions', 'workload', 'releases'], true), 404);

        $auditLogger->log(
            action: 'analytics.exported',
            subject: $actor,
            newValues: [
                'report' => $report,
                'project_ids' => $projectIds,
            ],
            actor: $actor,
        );

        $filename = "qa-{$report}-".now('Asia/Kolkata')->format('Ymd-His').'.csv';

        return new StreamedResponse(function () use ($report, $projectIds): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            match ($report) {
                'tickets' => $this->streamTickets($out, $projectIds),
                'executions' => $this->streamExecutions($out, $projectIds),
                'workload' => $this->streamWorkload($out, $projectIds),
                'releases' => $this->streamReleases($out, $projectIds),
            };

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  resource  $out
     * @param  list<int>  $projectIds
     */
    private function streamTickets($out, array $projectIds): void
    {
        fputcsv($out, ['Code', 'Project', 'Title', 'Status', 'Review Status', 'Severity', 'Priority', 'Assigned Tester', 'Raised By', 'Created (IST)']);

        Ticket::query()
            ->with(['project', 'severity', 'priority', 'assignee', 'raiser'])
            ->whereIn('project_id', $projectIds)
            ->orderBy('id')
            ->chunkById(250, function ($rows) use ($out): void {
                foreach ($rows as $t) {
                    $this->row($out, [
                        $t->code,
                        $t->project?->code,
                        $t->title,
                        $t->status->label(),
                        $t->review_status->label(),
                        $t->severity?->name,
                        $t->priority?->name,
                        $t->assignee?->name ?? 'Unassigned',
                        $t->raiser?->name,
                        $t->created_at?->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s'),
                    ]);
                }
            });
    }

    /**
     * @param  resource  $out
     * @param  list<int>  $projectIds
     */
    private function streamExecutions($out, array $projectIds): void
    {
        fputcsv($out, ['Project', 'Test Case', 'Run #', 'Result', 'Review Status', 'Executed By', 'Reviewed By', 'Executed (IST)']);

        TestExecution::query()
            ->with(['project', 'testCase', 'executor', 'reviewer'])
            ->whereIn('project_id', $projectIds)
            ->orderBy('id')
            ->chunkById(250, function ($rows) use ($out): void {
                foreach ($rows as $e) {
                    $this->row($out, [
                        $e->project?->code,
                        $e->testCase?->code,
                        $e->execution_no,
                        $e->result->label(),
                        $e->review_status->label(),
                        $e->executor?->name,
                        $e->reviewer?->name ?? '',
                        $e->executed_at?->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s'),
                    ]);
                }
            });
    }

    /**
     * @param  resource  $out
     * @param  list<int>  $projectIds
     */
    private function streamWorkload($out, array $projectIds): void
    {
        fputcsv($out, ['Tester', 'Email', 'Assigned Cases', 'Pending', 'In Review', 'Accepted', 'Retests Requested']);

        $rows = DB::table('test_cases')
            ->join('users', 'users.id', '=', 'test_cases.assigned_tester_id')
            ->whereIn('test_cases.project_id', $projectIds)
            ->selectRaw('
                users.id as user_id, users.name, users.email,
                COUNT(test_cases.id) as total,
                SUM(CASE WHEN test_cases.status IN (?, ?) THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN test_cases.status = ? THEN 1 ELSE 0 END) as in_review,
                SUM(CASE WHEN test_cases.status = ? THEN 1 ELSE 0 END) as accepted
            ', [TestCaseStatus::ASSIGNED->value, TestCaseStatus::READY->value, TestCaseStatus::PASSED->value, TestCaseStatus::ACCEPTED->value])
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('total')
            ->get();

        foreach ($rows as $r) {
            $retests = TestExecution::query()
                ->whereIn('project_id', $projectIds)
                ->where('executed_by', $r->user_id)
                ->where('review_status', TestExecutionReviewStatus::RETEST_REQUESTED->value)
                ->count();

            $this->row($out, [$r->name, $r->email, $r->total, $r->pending, $r->in_review, $r->accepted, $retests]);
        }
    }

    /**
     * @param  resource  $out
     * @param  list<int>  $projectIds
     */
    private function streamReleases($out, array $projectIds): void
    {
        fputcsv($out, ['Project', 'Version', 'Name', 'Status', 'Planned Date', 'Actual Date', 'Tickets']);

        Release::query()
            ->with('project')
            ->withCount('tickets')
            ->whereIn('project_id', $projectIds)
            ->orderBy('id')
            ->chunkById(250, function ($rows) use ($out): void {
                foreach ($rows as $r) {
                    $this->row($out, [
                        $r->project?->code,
                        $r->version,
                        $r->name,
                        $r->status->label(),
                        $r->planned_release_date?->format('Y-m-d') ?? '',
                        $r->actual_release_date?->format('Y-m-d') ?? '',
                        $r->tickets_count,
                    ]);
                }
            });
    }

    /**
     * @param  resource  $out
     * @param  list<mixed>  $values
     */
    private function row($out, array $values): void
    {
        $safe = array_map(static function ($val): string {
            $str = (string) ($val ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'".$str;
            }

            return $str;
        }, $values);

        fputcsv($out, $safe);
    }
}

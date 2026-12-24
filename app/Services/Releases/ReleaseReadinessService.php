<?php

namespace App\Services\Releases;

use App\Enums\TestCaseStatus;
use App\Enums\TestExecutionReviewStatus;
use App\Enums\TicketReviewStatus;
use App\Models\Release;
use App\Models\TestCase;
use App\Models\TestExecution;

/**
 * Pure, read-only release readiness calculator backed by real DB records.
 * Never silently closes tickets or approves executions.
 */
final class ReleaseReadinessService
{
    /**
     * @return array{
     *     total: int,
     *     open: int,
     *     pendingReview: int,
     *     awaitingTesting: int,
     *     failedOrBlocked: int,
     *     awaitingExecReview: int,
     *     readyToClose: int,
     *     closed: int,
     *     criticalHighOpen: int,
     *     readinessPercent: int
     * }
     */
    public function calculate(Release $release): array
    {
        $tickets = $release->tickets()
            ->with(['severity', 'testCases'])
            ->get();

        $total = $tickets->count();
        $open = 0;
        $pendingReview = 0;
        $awaitingTesting = 0;
        $failedOrBlocked = 0;
        $awaitingExecReview = 0;
        $readyToClose = 0;
        $closed = 0;
        $criticalHighOpen = 0;

        $allTicketIds = $tickets->pluck('id')->all();
        $pendingReviewCaseIds = $allTicketIds === []
            ? []
            : TestExecution::query()
                ->join('test_cases', 'test_cases.id', '=', 'test_executions.test_case_id')
                ->whereIn('test_cases.ticket_id', $allTicketIds)
                ->where('test_executions.review_status', TestExecutionReviewStatus::PENDING->value)
                ->pluck('test_cases.ticket_id')
                ->unique()
                ->all();

        foreach ($tickets as $ticket) {
            if ($ticket->status->isTerminal()) {
                $closed++;

                continue;
            }

            $open++;

            $sevCode = strtolower((string) ($ticket->severity?->code ?? ''));
            if (in_array($sevCode, ['critical', 'high'], true)) {
                $criticalHighOpen++;
            }

            if ($ticket->review_status === TicketReviewStatus::PENDING_REVIEW) {
                $pendingReview++;
            }

            if (in_array($ticket->id, $pendingReviewCaseIds, true)) {
                $awaitingExecReview++;
            }

            $cases = $ticket->testCases;
            if ($cases->isEmpty()) {
                if ($ticket->review_status === TicketReviewStatus::APPROVED) {
                    $awaitingTesting++;
                }

                continue;
            }

            $hasFailOrBlock = $cases->contains(
                fn (TestCase $c): bool => in_array($c->status, [TestCaseStatus::FAILED, TestCaseStatus::BLOCKED], true)
            );
            if ($hasFailOrBlock) {
                $failedOrBlocked++;
            }

            $allAccepted = $cases->every(fn (TestCase $c): bool => $c->status === TestCaseStatus::ACCEPTED);
            if ($allAccepted && $ticket->review_status === TicketReviewStatus::APPROVED) {
                $readyToClose++;
            } elseif (! $hasFailOrBlock) {
                $awaitingTesting++;
            }
        }

        $readinessPercent = $total > 0 ? (int) round((($closed + $readyToClose) / $total) * 100) : 0;

        return [
            'total' => $total,
            'open' => $open,
            'pendingReview' => $pendingReview,
            'awaitingTesting' => $awaitingTesting,
            'failedOrBlocked' => $failedOrBlocked,
            'awaitingExecReview' => $awaitingExecReview,
            'readyToClose' => $readyToClose,
            'closed' => $closed,
            'criticalHighOpen' => $criticalHighOpen,
            'readinessPercent' => $readinessPercent,
        ];
    }
}

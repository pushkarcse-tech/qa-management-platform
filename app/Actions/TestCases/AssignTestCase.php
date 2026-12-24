<?php

namespace App\Actions\TestCases;

use App\Enums\PermissionKey;
use App\Enums\TestCaseStatus;
use App\Models\TestCase;
use App\Models\TestCaseHistory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Assign, reassign, or unassign a single test case's QA Tester.
 *
 * Many-to-one by design: one QA Tester may hold any number of test cases across
 * the same ticket, multiple tickets, and multiple authorized projects.
 * Independent of ticket-level `current_assignee_id`.
 */
final class AssignTestCase
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, TestCase $testCase, ?User $tester, ?string $reason = null): TestCase
    {
        $project = $testCase->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TEST_CASE_ASSIGN)) {
            throw new AuthorizationException('You are not authorized to assign test cases in this project.');
        }

        if ($tester !== null) {
            if (! $project->hasActiveMember($tester)
                || ! $this->scopeService->hasActiveProjectPermission($tester, $project, PermissionKey::TEST_EXECUTION_CREATE)) {
                throw ValidationException::withMessages([
                    'assigned_tester_id' => __('Test cases may only be assigned to active QA Testers in the same project.'),
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $testCase, $tester, $reason): TestCase {
            /** @var TestCase $locked */
            $locked = TestCase::query()->whereKey($testCase->getKey())->lockForUpdate()->firstOrFail();

            $fromId = $locked->assigned_tester_id;
            $toId = $tester?->getKey();

            if ($fromId === $toId) {
                return $locked;
            }

            $newStatus = match (true) {
                $tester !== null && $locked->status === TestCaseStatus::READY => TestCaseStatus::ASSIGNED,
                $tester === null && $locked->status === TestCaseStatus::ASSIGNED => TestCaseStatus::READY,
                default => $locked->status,
            };

            $locked->forceFill([
                'assigned_tester_id' => $toId,
                'status' => $newStatus,
            ])->save();

            $cleanReason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

            TestCaseHistory::query()->create([
                'test_case_id' => $locked->getKey(),
                'event_type' => $tester !== null ? 'assigned' : 'unassigned',
                'actor_id' => $actor->getKey(),
                'from_user_id' => $fromId,
                'to_user_id' => $toId,
                'comment' => $cleanReason ?? ($tester !== null ? "Assigned to {$tester->name}" : 'Tester unassigned'),
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: $tester !== null ? 'test_case.assigned' : 'test_case.unassigned',
                subject: $locked,
                oldValues: ['assigned_tester_id' => $fromId],
                newValues: ['assigned_tester_id' => $toId, 'reason' => $cleanReason],
                actor: $actor,
            );

            if ($tester !== null) {
                app(QaNotificationService::class)->notifyUser(
                    project: $locked->project,
                    recipient: $tester,
                    actor: $actor,
                    event: 'test_case.reassigned',
                    title: "Test case assigned: {$locked->code}",
                    body: $cleanReason ?? $locked->title,
                    url: route('projects.test-cases.show', [$locked->project, $locked]),
                    dedupeKey: "tc:{$locked->id}:assigned:{$tester->id}:".now()->format('YmdHisv'),
                );
            }

            return $locked;
        });
    }
}

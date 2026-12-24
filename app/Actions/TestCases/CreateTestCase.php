<?php

namespace App\Actions\TestCases;

use App\Enums\PermissionKey;
use App\Enums\TestCaseStatus;
use App\Enums\TicketReviewStatus;
use App\Models\Project;
use App\Models\TestCase;
use App\Models\TestCaseHistory;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CreateTestCase
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, Ticket $ticket, array $data): TestCase
    {
        $project = $ticket->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TEST_CASE_CREATE)) {
            throw new AuthorizationException('You are not authorized to create test cases in this project.');
        }

        $projectId = (int) $project->getKey();

        if ($ticket->review_status !== TicketReviewStatus::APPROVED) {
            throw ValidationException::withMessages([
                'ticket' => __('Test cases can only be created for approved tickets. Current review status: :status.', [
                    'status' => $ticket->review_status->label(),
                ]),
            ]);
        }

        $validated = Validator::make([
            'title' => trim((string) ($data['title'] ?? '')),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'preconditions' => isset($data['preconditions']) ? trim((string) $data['preconditions']) : null,
            'test_steps' => trim((string) ($data['test_steps'] ?? '')),
            'expected_result' => trim((string) ($data['expected_result'] ?? '')),
            'priority_id' => ! empty($data['priority_id']) ? (int) $data['priority_id'] : null,
            'assigned_tester_id' => ! empty($data['assigned_tester_id']) ? (int) $data['assigned_tester_id'] : null,
        ], [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'preconditions' => ['nullable', 'string', 'max:10000'],
            'test_steps' => ['required', 'string', 'max:20000'],
            'expected_result' => ['required', 'string', 'max:10000'],
            'priority_id' => ['required', 'integer', Rule::exists('project_priorities', 'id')->where('project_id', $projectId)->where('is_active', true)],
            'assigned_tester_id' => ['nullable', 'integer', 'exists:users,id'],
        ])->validate();

        $assignee = null;
        if ($validated['assigned_tester_id'] !== null) {
            /** @var User $assignee */
            $assignee = User::query()->findOrFail($validated['assigned_tester_id']);

            if (! $this->scopeService->hasActiveProjectPermission($assignee, $project, PermissionKey::TEST_EXECUTION_CREATE)) {
                throw ValidationException::withMessages([
                    'assigned_tester_id' => __('Test cases may only be assigned to active QA members in the same project.'),
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $project, $ticket, $validated, $assignee): TestCase {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::query()
                ->where('project_id', $project->getKey())
                ->whereKey($ticket->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTicket->review_status !== TicketReviewStatus::APPROVED) {
                throw ValidationException::withMessages([
                    'ticket' => __('Test cases can only be created for approved tickets. Current review status: :status.', [
                        'status' => $lockedTicket->review_status->label(),
                    ]),
                ]);
            }

            $number = $this->allocateNextNumber($project);

            $testCase = new TestCase;
            $testCase->forceFill([
                'project_id' => $project->getKey(),
                'ticket_id' => $ticket->getKey(),
                'case_no' => $number['case_no'],
                'code' => $number['code'],
                'title' => $validated['title'],
                'description' => ($validated['description'] ?? '') !== '' ? $validated['description'] : null,
                'preconditions' => ($validated['preconditions'] ?? '') !== '' ? $validated['preconditions'] : null,
                'test_steps' => $validated['test_steps'],
                'expected_result' => $validated['expected_result'],
                'priority_id' => $validated['priority_id'],
                'status' => $assignee ? TestCaseStatus::ASSIGNED : TestCaseStatus::READY,
                'assigned_tester_id' => $assignee?->getKey(),
                'created_by' => $actor->getKey(),
            ])->save();

            TestCaseHistory::query()->create([
                'test_case_id' => $testCase->getKey(),
                'event_type' => 'created',
                'actor_id' => $actor->getKey(),
                'to_user_id' => $assignee?->getKey(),
                'comment' => $assignee ? "Created and assigned to {$assignee->name}" : 'Test case created',
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'test_case.created',
                subject: $testCase,
                newValues: [
                    'code' => $testCase->code,
                    'project_id' => $project->getKey(),
                    'ticket_id' => $ticket->getKey(),
                    'assigned_tester_id' => $assignee?->getKey(),
                ],
                actor: $actor,
            );

            if ($assignee !== null) {
                app(QaNotificationService::class)->notifyUser(
                    project: $project,
                    recipient: $assignee,
                    actor: $actor,
                    event: 'test_case.assigned',
                    title: "New test case assigned: {$testCase->code}",
                    body: $testCase->title,
                    url: route('projects.test-cases.show', [$project, $testCase]),
                    dedupeKey: "tc:{$testCase->id}:assigned:{$assignee->id}:init",
                );
            }

            return $testCase;
        });
    }

    /**
     * @return array{case_no: int, code: string}
     */
    private function allocateNextNumber(Project $project): array
    {
        $counter = DB::table('project_test_case_counters')
            ->where('project_id', $project->getKey())
            ->lockForUpdate()
            ->first();

        if ($counter === null) {
            DB::table('project_test_case_counters')->insert([
                'project_id' => $project->getKey(),
                'next_number' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $caseNo = 1;
        } else {
            $caseNo = (int) $counter->next_number;
            DB::table('project_test_case_counters')
                ->where('project_id', $project->getKey())
                ->update([
                    'next_number' => $caseNo + 1,
                    'updated_at' => now(),
                ]);
        }

        return [
            'case_no' => $caseNo,
            'code' => "{$project->code}-TC-{$caseNo}",
        ];
    }
}

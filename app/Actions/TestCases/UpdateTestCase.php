<?php

namespace App\Actions\TestCases;

use App\Enums\PermissionKey;
use App\Models\TestCase;
use App\Models\TestCaseHistory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class UpdateTestCase
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, TestCase $testCase, array $data): TestCase
    {
        $project = $testCase->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TEST_CASE_UPDATE)) {
            throw new AuthorizationException('You are not authorized to edit this test case.');
        }

        $projectId = (int) $project->getKey();

        $validated = Validator::make([
            'title' => trim((string) ($data['title'] ?? '')),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'preconditions' => isset($data['preconditions']) ? trim((string) $data['preconditions']) : null,
            'test_steps' => trim((string) ($data['test_steps'] ?? '')),
            'expected_result' => trim((string) ($data['expected_result'] ?? '')),
            'priority_id' => ! empty($data['priority_id']) ? (int) $data['priority_id'] : null,
        ], [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'preconditions' => ['nullable', 'string', 'max:10000'],
            'test_steps' => ['required', 'string', 'max:20000'],
            'expected_result' => ['required', 'string', 'max:10000'],
            'priority_id' => ['required', 'integer', Rule::exists('project_priorities', 'id')->where('project_id', $projectId)->where('is_active', true)],
        ])->validate();

        return DB::transaction(function () use ($actor, $testCase, $validated): TestCase {
            /** @var TestCase $locked */
            $locked = TestCase::query()->whereKey($testCase->getKey())->lockForUpdate()->firstOrFail();

            $old = $locked->only(['title', 'description', 'preconditions', 'test_steps', 'expected_result', 'priority_id']);

            $locked->forceFill([
                'title' => $validated['title'],
                'description' => ($validated['description'] ?? '') !== '' ? $validated['description'] : null,
                'preconditions' => ($validated['preconditions'] ?? '') !== '' ? $validated['preconditions'] : null,
                'test_steps' => $validated['test_steps'],
                'expected_result' => $validated['expected_result'],
                'priority_id' => $validated['priority_id'],
            ])->save();

            TestCaseHistory::query()->create([
                'test_case_id' => $locked->getKey(),
                'event_type' => 'updated',
                'actor_id' => $actor->getKey(),
                'comment' => 'Test case definition updated',
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'test_case.updated',
                subject: $locked,
                oldValues: $old,
                newValues: $locked->only(['title', 'description', 'preconditions', 'test_steps', 'expected_result', 'priority_id']),
                actor: $actor,
            );

            return $locked;
        });
    }
}

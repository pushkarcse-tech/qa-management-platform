<?php

namespace App\Actions\Projects;

use App\Enums\PermissionKey;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Chat\ProjectChatService;
use DateTimeZone;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class CreateProject
{
    /**
     * Default D-18 severities seeded per new project.
     *
     * @var list<array{name: string, code: string, sort_order: int}>
     */
    public const array DEFAULT_SEVERITIES = [
        ['name' => 'Critical', 'code' => 'critical', 'sort_order' => 10],
        ['name' => 'High', 'code' => 'high', 'sort_order' => 20],
        ['name' => 'Medium', 'code' => 'medium', 'sort_order' => 30],
        ['name' => 'Low', 'code' => 'low', 'sort_order' => 40],
    ];

    /**
     * Default D-18 priorities seeded per new project.
     *
     * @var list<array{name: string, code: string, sort_order: int}>
     */
    public const array DEFAULT_PRIORITIES = [
        ['name' => 'P1 Urgent', 'code' => 'p1', 'sort_order' => 10],
        ['name' => 'P2 High', 'code' => 'p2', 'sort_order' => 20],
        ['name' => 'P3 Normal', 'code' => 'p3', 'sort_order' => 30],
        ['name' => 'P4 Low', 'code' => 'p4', 'sort_order' => 40],
    ];

    /**
     * Starter environments seeded per new project.
     *
     * @var list<array{name: string, code: string, sort_order: int}>
     */
    public const array DEFAULT_ENVIRONMENTS = [
        ['name' => 'Development', 'code' => 'development', 'sort_order' => 10],
        ['name' => 'Staging', 'code' => 'staging', 'sort_order' => 20],
        ['name' => 'Production', 'code' => 'production', 'sort_order' => 30],
    ];

    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
        private readonly ProjectChatService $chatService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data): Project
    {
        if (! $this->scopeService->authorizeGlobalBypass(
            $actor,
            PermissionKey::PROJECT_CREATE,
            context: ['operation' => 'project.create'],
        )) {
            throw new AuthorizationException('You are not authorized to create projects.');
        }

        $normalized = [
            'name' => trim((string) ($data['name'] ?? '')),
            'code' => strtoupper(trim((string) ($data['code'] ?? ''))),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'start_date' => ! empty($data['start_date']) ? $data['start_date'] : null,
            'timezone' => ! empty($data['timezone']) ? (string) $data['timezone'] : 'Asia/Kolkata',
        ];

        Validator::make($normalized, [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'min:2', 'max:16', 'regex:/^[A-Z][A-Z0-9]*$/', Rule::unique('projects', 'code')],
            'description' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['nullable', 'date'],
            'timezone' => ['required', 'string', Rule::in(DateTimeZone::listIdentifiers())],
        ], [
            'code.regex' => __('Project code must start with a letter and contain only uppercase letters and digits (e.g. PRJ, WEB2).'),
        ])->validate();

        return DB::transaction(function () use ($actor, $normalized): Project {
            $project = new Project;
            $project->forceFill([
                'name' => $normalized['name'],
                'code' => $normalized['code'],
                'description' => $normalized['description'] !== '' ? $normalized['description'] : null,
                'status' => ProjectStatus::ACTIVE,
                'start_date' => $normalized['start_date'],
                'timezone' => $normalized['timezone'],
                'created_by' => $actor->getKey(),
            ])->save();

            // Seed D-18 default taxonomies. (Numerical SLA durations remain open and are intentionally excluded.)
            $project->severities()->createMany(self::DEFAULT_SEVERITIES);
            $project->priorities()->createMany(self::DEFAULT_PRIORITIES);
            $project->environments()->createMany(self::DEFAULT_ENVIRONMENTS);

            $this->chatService->ensureGroupForProject($project, $actor);

            // Note (D-05): Creator is intentionally NOT auto-added as a project member.
            $this->auditLogger->log(
                action: 'project.created',
                subject: $project,
                newValues: [
                    'name' => $project->name,
                    'code' => $project->code,
                    'status' => $project->status->value,
                    'timezone' => $project->timezone,
                ],
                actor: $actor,
            );

            return $project;
        });
    }
}

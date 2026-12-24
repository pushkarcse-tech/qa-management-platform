<?php

namespace App\Actions\Projects;

use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use DateTimeZone;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class UpdateProject
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, Project $project, array $data): Project
    {
        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::PROJECT_UPDATE)) {
            throw new AuthorizationException('You are not authorized to update this project.');
        }

        $normalized = [
            'name' => trim((string) ($data['name'] ?? '')),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'start_date' => ! empty($data['start_date']) ? $data['start_date'] : null,
            'timezone' => ! empty($data['timezone']) ? (string) $data['timezone'] : $project->timezone,
        ];

        Validator::make($normalized, [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['nullable', 'date'],
            'timezone' => ['required', 'string', Rule::in(DateTimeZone::listIdentifiers())],
        ])->validate();

        return DB::transaction(function () use ($actor, $project, $normalized): Project {
            /** @var Project $locked */
            $locked = Project::query()->whereKey($project->getKey())->lockForUpdate()->firstOrFail();

            $old = [
                'name' => $locked->name,
                'description' => $locked->description,
                'start_date' => $locked->start_date?->toDateString(),
                'timezone' => $locked->timezone,
            ];

            $locked->forceFill([
                'name' => $normalized['name'],
                'description' => $normalized['description'] !== '' ? $normalized['description'] : null,
                'start_date' => $normalized['start_date'],
                'timezone' => $normalized['timezone'],
            ])->save();

            $this->auditLogger->log(
                action: 'project.updated',
                subject: $locked,
                oldValues: $old,
                newValues: [
                    'name' => $locked->name,
                    'description' => $locked->description,
                    'start_date' => $locked->start_date?->toDateString(),
                    'timezone' => $locked->timezone,
                ],
                actor: $actor,
            );

            return $locked;
        });
    }
}

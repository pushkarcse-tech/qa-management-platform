<?php

namespace App\Actions\Projects;

use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\ProjectEnvironment;
use App\Models\ProjectModule;
use App\Models\ProjectPriority;
use App\Models\ProjectSeverity;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

final class ManageProjectTaxonomy
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function addItem(User $actor, Project $project, string $type, string $name, ?string $code = null, int $sortOrder = 50): Model
    {
        $this->authorize($actor, $project);

        $table = $this->tableFor($type);
        $cleanName = trim($name);
        $cleanCode = strtolower(trim($code !== null && $code !== '' ? $code : Str::slug($cleanName, '_')));

        Validator::make([
            'name' => $cleanName,
            'code' => $cleanCode,
            'sort_order' => $sortOrder,
        ], [
            'name' => ['required', 'string', 'max:'.($type === 'module' ? '100' : '60')],
            'code' => [
                'required',
                'string',
                'max:32',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique($table, 'code')->where('project_id', $project->getKey()),
            ],
            'sort_order' => ['integer', 'min:0', 'max:9999'],
        ])->validate();

        return DB::transaction(function () use ($actor, $project, $type, $cleanName, $cleanCode, $sortOrder): Model {
            $payload = [
                'name' => $cleanName,
                'code' => $cleanCode,
                'is_active' => true,
            ];

            if ($type !== 'module') {
                $payload['sort_order'] = $sortOrder;
            }

            $item = $this->relationFor($project, $type)->create($payload);

            $this->auditLogger->log(
                action: 'project.taxonomy_added',
                subject: $project,
                newValues: ['type' => $type, 'name' => $cleanName, 'code' => $cleanCode],
                actor: $actor,
            );

            return $item;
        });
    }

    public function toggleActive(User $actor, Project $project, string $type, int $itemId): Model
    {
        $this->authorize($actor, $project);

        return DB::transaction(function () use ($actor, $project, $type, $itemId): Model {
            /** @var ProjectModule|ProjectSeverity|ProjectPriority|ProjectEnvironment $item */
            $item = $this->relationFor($project, $type)->whereKey($itemId)->firstOrFail();
            $old = (bool) $item->is_active;

            $item->forceFill(['is_active' => ! $old])->save();

            $this->auditLogger->log(
                action: 'project.taxonomy_toggled',
                subject: $project,
                oldValues: ['type' => $type, 'code' => $item->code, 'is_active' => $old],
                newValues: ['type' => $type, 'code' => $item->code, 'is_active' => ! $old],
                actor: $actor,
            );

            return $item;
        });
    }

    private function authorize(User $actor, Project $project): void
    {
        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::PROJECT_UPDATE)) {
            throw new AuthorizationException('You are not authorized to configure this project.');
        }
    }

    private function tableFor(string $type): string
    {
        return match ($type) {
            'module' => 'project_modules',
            'severity' => 'project_severities',
            'priority' => 'project_priorities',
            'environment' => 'project_environments',
            default => throw new InvalidArgumentException("Unknown taxonomy type [{$type}]."),
        };
    }

    private function relationFor(Project $project, string $type)
    {
        return match ($type) {
            'module' => $project->modules(),
            'severity' => $project->severities(),
            'priority' => $project->priorities(),
            'environment' => $project->environments(),
            default => throw new InvalidArgumentException("Unknown taxonomy type [{$type}]."),
        };
    }
}

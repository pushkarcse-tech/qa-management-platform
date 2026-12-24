<?php

namespace App\Actions\Tickets;

use App\Enums\PermissionKey;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Content\RichTextSanitizer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class UpdateTicket
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
        private readonly RichTextSanitizer $sanitizer,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, Ticket $ticket, array $data): Ticket
    {
        $project = $ticket->project;

        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TICKET_UPDATE)) {
            throw new AuthorizationException('You are not authorized to edit this ticket.');
        }

        // D-07: Core reproduction fields are locked once development starts.
        if (! $ticket->status->allowsCoreFieldEdits()) {
            throw ValidationException::withMessages([
                'status' => __('Core ticket fields are locked once development starts (D-07).'),
            ]);
        }

        $projectId = (int) $project->getKey();

        $cleanDescription = $this->sanitizer->sanitize((string) ($data['description'] ?? ''));

        $validated = Validator::make([
            'title' => trim((string) ($data['title'] ?? '')),
            'description' => $cleanDescription,
            'module_id' => ! empty($data['module_id']) ? (int) $data['module_id'] : null,
            'severity_id' => ! empty($data['severity_id']) ? (int) $data['severity_id'] : null,
            'priority_id' => ! empty($data['priority_id']) ? (int) $data['priority_id'] : null,
            'environment_id' => ! empty($data['environment_id']) ? (int) $data['environment_id'] : null,
            'build_version' => isset($data['build_version']) ? trim((string) $data['build_version']) : null,
        ], [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:20000'],
            'module_id' => ['nullable', 'integer', Rule::exists('project_modules', 'id')->where('project_id', $projectId)->where('is_active', true)],
            'severity_id' => ['required', 'integer', Rule::exists('project_severities', 'id')->where('project_id', $projectId)->where('is_active', true)],
            'priority_id' => ['required', 'integer', Rule::exists('project_priorities', 'id')->where('project_id', $projectId)->where('is_active', true)],
            'environment_id' => ['nullable', 'integer', Rule::exists('project_environments', 'id')->where('project_id', $projectId)->where('is_active', true)],
            'build_version' => ['nullable', 'string', 'max:100'],
        ])->validate();

        return DB::transaction(function () use ($actor, $ticket, $validated): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->allowsCoreFieldEdits()) {
                throw ValidationException::withMessages([
                    'status' => __('Core ticket fields are locked once development starts (D-07).'),
                ]);
            }

            $old = $locked->only(['title', 'description', 'module_id', 'severity_id', 'priority_id', 'environment_id', 'build_version']);

            $locked->forceFill([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'module_id' => $validated['module_id'],
                'severity_id' => $validated['severity_id'],
                'priority_id' => $validated['priority_id'],
                'environment_id' => $validated['environment_id'],
                'build_version' => ($validated['build_version'] ?? '') !== '' ? $validated['build_version'] : null,
            ])->save();

            $this->auditLogger->log(
                action: 'ticket.updated',
                subject: $locked,
                oldValues: $old,
                newValues: $locked->only(['title', 'description', 'module_id', 'severity_id', 'priority_id', 'environment_id', 'build_version']),
                actor: $actor,
            );

            return $locked;
        });
    }
}

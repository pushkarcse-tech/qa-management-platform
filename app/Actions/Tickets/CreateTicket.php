<?php

namespace App\Actions\Tickets;

use App\Enums\PermissionKey;
use App\Enums\TicketReviewStatus;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Content\RichTextSanitizer;
use App\Services\Notifications\QaNotificationService;
use App\Services\Tickets\TicketStateMachine;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CreateTicket
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly TicketStateMachine $stateMachine,
        private readonly AuditLogger $auditLogger,
        private readonly RichTextSanitizer $sanitizer,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, Project $project, array $data): Ticket
    {
        if ($project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TICKET_CREATE)) {
            throw new AuthorizationException('You are not authorized to create tickets in this project.');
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
            'assigned_tester_id' => ! empty($data['assigned_tester_id']) ? (int) $data['assigned_tester_id'] : null,
        ], [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:20000'],
            'module_id' => [
                'nullable',
                'integer',
                Rule::exists('project_modules', 'id')->where('project_id', $projectId)->where('is_active', true),
            ],
            'severity_id' => [
                'required',
                'integer',
                Rule::exists('project_severities', 'id')->where('project_id', $projectId)->where('is_active', true),
            ],
            'priority_id' => [
                'required',
                'integer',
                Rule::exists('project_priorities', 'id')->where('project_id', $projectId)->where('is_active', true),
            ],
            'environment_id' => [
                'nullable',
                'integer',
                Rule::exists('project_environments', 'id')->where('project_id', $projectId)->where('is_active', true),
            ],
            'build_version' => ['nullable', 'string', 'max:100'],
            'assigned_tester_id' => ['nullable', 'integer', 'exists:users,id'],
        ])->validate();

        $assignee = null;
        if ($validated['assigned_tester_id'] !== null) {
            if (! $this->scopeService->hasActiveProjectPermission($actor, $project, PermissionKey::TICKET_ASSIGN)) {
                throw new AuthorizationException('You are not authorized to assign a QA Tester when creating a ticket.');
            }

            /** @var User $assignee */
            $assignee = User::query()->findOrFail($validated['assigned_tester_id']);

            if (! $project->hasActiveMember($assignee)
                || ! $this->scopeService->hasActiveProjectPermission($assignee, $project, PermissionKey::TEST_EXECUTION_CREATE)) {
                throw ValidationException::withMessages([
                    'assigned_tester_id' => __('Only active QA Testers in this project can be assigned to a ticket.'),
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $project, $validated, $assignee): Ticket {
            $number = $this->stateMachine->allocateNextNumber($project);

            // D-07: No `draft` status in v1; tickets enter `open` directly.
            $ticket = new Ticket;
            $ticket->forceFill([
                'project_id' => $project->getKey(),
                'ticket_no' => $number['ticket_no'],
                'code' => $number['code'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'module_id' => $validated['module_id'],
                'severity_id' => $validated['severity_id'],
                'priority_id' => $validated['priority_id'],
                'environment_id' => $validated['environment_id'],
                'build_version' => ($validated['build_version'] ?? '') !== '' ? $validated['build_version'] : null,
                'status' => TicketStatus::OPEN,
                'review_status' => TicketReviewStatus::PENDING_REVIEW,
                'raised_by' => $actor->getKey(),
                'current_assignee_id' => $assignee?->getKey(),
                'current_reverifier_id' => $assignee?->getKey() ?? $actor->getKey(),
                'raised_at' => now(),
            ])->save();

            if ($assignee !== null) {
                TicketAssignment::query()->create([
                    'ticket_id' => $ticket->getKey(),
                    'from_user_id' => null,
                    'to_user_id' => $assignee->getKey(),
                    'assigned_by' => $actor->getKey(),
                    'reason' => 'Assigned on ticket creation',
                    'assigned_at' => now(),
                ]);
            }

            TicketStatusHistory::query()->create([
                'ticket_id' => $ticket->getKey(),
                'from_status' => null,
                'to_status' => TicketStatus::OPEN->value,
                'actor_id' => $actor->getKey(),
                'comment' => $assignee ? "Ticket raised and assigned to {$assignee->name}" : 'Ticket raised',
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'ticket.created',
                subject: $ticket,
                newValues: [
                    'code' => $ticket->code,
                    'project_id' => $project->getKey(),
                    'title' => $ticket->title,
                    'severity_id' => $ticket->severity_id,
                    'priority_id' => $ticket->priority_id,
                    'assigned_tester_id' => $assignee?->getKey(),
                    'status' => $ticket->status->value,
                ],
                actor: $actor,
            );

            $notifier = app(QaNotificationService::class);
            $url = route('projects.tickets.show', [$project, $ticket]);

            $notifier->notifyMembersWithPermission(
                project: $project,
                permission: PermissionKey::TICKET_APPROVE,
                actor: $actor,
                event: 'ticket.submitted_for_review',
                title: "Ticket {$ticket->code} awaiting review",
                body: "{$actor->name} raised \"{$ticket->title}\".",
                url: $url,
                dedupePrefix: "ticket:{$ticket->id}:review:initial",
            );

            if ($assignee !== null) {
                $notifier->notifyUser(
                    project: $project,
                    recipient: $assignee,
                    actor: $actor,
                    event: 'ticket.assigned',
                    title: "Assigned to {$ticket->code}",
                    body: $ticket->title,
                    url: $url,
                    dedupeKey: "ticket:{$ticket->id}:assigned:{$assignee->id}:init",
                );
            }

            return $ticket;
        });
    }
}

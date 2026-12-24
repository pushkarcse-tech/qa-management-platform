<?php

namespace App\Livewire\Tickets;

use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReassignTicket;
use App\Actions\Tickets\UpdateTicket;
use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class TicketForm extends Component
{
    public Project $project;

    public ?Ticket $ticket = null;

    public string $title = '';

    public string $description = '';

    public string $moduleId = '';

    public string $severityId = '';

    public string $priorityId = '';

    public string $environmentId = '';

    public string $buildVersion = '';

    public string $assignedTesterId = '';

    public function mount(Project $project, ?Ticket $ticket = null): void
    {
        $this->project = $project;
        $this->ticket = $ticket;

        if ($this->ticket !== null) {
            $this->authorize('update', $this->ticket);
            $this->title = $this->ticket->title;
            $this->description = $this->ticket->description;
            $this->moduleId = (string) ($this->ticket->module_id ?? '');
            $this->severityId = (string) $this->ticket->severity_id;
            $this->priorityId = (string) $this->ticket->priority_id;
            $this->environmentId = (string) ($this->ticket->environment_id ?? '');
            $this->buildVersion = (string) ($this->ticket->build_version ?? '');
            $this->assignedTesterId = (string) ($this->ticket->current_assignee_id ?? '');
        } else {
            $this->authorize('create', [Ticket::class, $this->project]);
            $defaultSeverity = $project->severities()->where('is_active', true)->where('code', 'medium')->first()
                ?? $project->severities()->where('is_active', true)->first();
            $defaultPriority = $project->priorities()->where('is_active', true)->where('code', 'p3')->first()
                ?? $project->priorities()->where('is_active', true)->first();

            $this->severityId = (string) ($defaultSeverity?->getKey() ?? '');
            $this->priorityId = (string) ($defaultPriority?->getKey() ?? '');
        }
    }

    public function save(
        CreateTicket $createAction,
        UpdateTicket $updateAction,
        ReassignTicket $reassignAction,
        PermissionScopeService $scopeService,
    ): mixed {
        $this->resetErrorBag();

        /** @var User $actor */
        $actor = Auth::user();
        $canAssign = $scopeService->hasActiveProjectPermission($actor, $this->project, PermissionKey::TICKET_ASSIGN);

        $payload = [
            'title' => $this->title,
            'description' => $this->description,
            'module_id' => $this->moduleId !== '' ? (int) $this->moduleId : null,
            'severity_id' => $this->severityId !== '' ? (int) $this->severityId : null,
            'priority_id' => $this->priorityId !== '' ? (int) $this->priorityId : null,
            'environment_id' => $this->environmentId !== '' ? (int) $this->environmentId : null,
            'build_version' => $this->buildVersion,
        ];

        if ($canAssign && $this->ticket === null && $this->assignedTesterId !== '') {
            $payload['assigned_tester_id'] = (int) $this->assignedTesterId;
        }

        try {
            if ($this->ticket !== null) {
                $this->authorize('update', $this->ticket);
                $saved = $updateAction->handle($actor, $this->ticket, $payload);

                if ($canAssign) {
                    $newAssigneeId = $this->assignedTesterId !== '' ? (int) $this->assignedTesterId : null;
                    if ($newAssigneeId !== $saved->current_assignee_id) {
                        $assignee = $newAssigneeId !== null ? User::query()->findOrFail($newAssigneeId) : null;
                        $saved = $reassignAction->handle($actor, $saved, $assignee, 'Updated via ticket edit');
                    }
                }

                session()->flash('status', "Ticket {$saved->code} updated.");
            } else {
                $this->authorize('create', [Ticket::class, $this->project]);
                $saved = $createAction->handle($actor, $this->project, $payload);
                session()->flash('status', "Ticket {$saved->code} created.");
            }
        } catch (ValidationException $e) {
            $map = [
                'module_id' => 'moduleId',
                'severity_id' => 'severityId',
                'priority_id' => 'priorityId',
                'environment_id' => 'environmentId',
                'build_version' => 'buildVersion',
                'assigned_tester_id' => 'assignedTesterId',
                'assignee_id' => 'assignedTesterId',
            ];

            foreach ($e->errors() as $field => $messages) {
                $this->addError($map[$field] ?? $field, $messages[0]);
            }

            return null;
        }

        return redirect()->route('projects.tickets.show', [$this->project, $saved]);
    }

    public function render(PermissionScopeService $scopeService): View
    {
        if ($this->ticket !== null) {
            $this->authorize('update', $this->ticket);
        } else {
            $this->authorize('create', [Ticket::class, $this->project]);
        }

        /** @var User $actor */
        $actor = Auth::user();
        $canAssign = $scopeService->hasActiveProjectPermission($actor, $this->project, PermissionKey::TICKET_ASSIGN);

        $testers = $canAssign
            ? $this->project->members()
                ->with('user')
                ->where('status', ProjectMember::STATUS_ACTIVE)
                ->get()
                ->pluck('user')
                ->filter(fn (?User $u): bool => $u !== null && $u->is_active && $scopeService->hasActiveProjectPermission($u, $this->project, PermissionKey::TEST_EXECUTION_CREATE))
                ->values()
            : collect();

        return view('livewire.tickets.ticket-form', [
            'modules' => $this->project->modules()->where('is_active', true)->get(),
            'severities' => $this->project->severities()->where('is_active', true)->get(),
            'priorities' => $this->project->priorities()->where('is_active', true)->get(),
            'environments' => $this->project->environments()->where('is_active', true)->get(),
            'testers' => $testers,
            'canAssign' => $canAssign,
            'isEditing' => $this->ticket !== null,
        ]);
    }
}

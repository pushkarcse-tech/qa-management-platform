<?php

namespace App\Livewire\Tickets;

use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\UpdateTicket;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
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

    public function save(CreateTicket $createAction, UpdateTicket $updateAction): mixed
    {
        $this->resetErrorBag();

        /** @var User $actor */
        $actor = Auth::user();

        $payload = [
            'title' => $this->title,
            'description' => $this->description,
            'module_id' => $this->moduleId !== '' ? (int) $this->moduleId : null,
            'severity_id' => $this->severityId !== '' ? (int) $this->severityId : null,
            'priority_id' => $this->priorityId !== '' ? (int) $this->priorityId : null,
            'environment_id' => $this->environmentId !== '' ? (int) $this->environmentId : null,
            'build_version' => $this->buildVersion,
        ];

        try {
            if ($this->ticket !== null) {
                $this->authorize('update', $this->ticket);
                $saved = $updateAction->handle($actor, $this->ticket, $payload);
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
            ];

            foreach ($e->errors() as $field => $messages) {
                $this->addError($map[$field] ?? $field, $messages[0]);
            }

            return null;
        }

        return redirect()->route('projects.tickets.show', [$this->project, $saved]);
    }

    public function render(): View
    {
        if ($this->ticket !== null) {
            $this->authorize('update', $this->ticket);
        } else {
            $this->authorize('create', [Ticket::class, $this->project]);
        }

        return view('livewire.tickets.ticket-form', [
            'modules' => $this->project->modules()->where('is_active', true)->get(),
            'severities' => $this->project->severities()->where('is_active', true)->get(),
            'priorities' => $this->project->priorities()->where('is_active', true)->get(),
            'environments' => $this->project->environments()->where('is_active', true)->get(),
            'isEditing' => $this->ticket !== null,
        ]);
    }
}

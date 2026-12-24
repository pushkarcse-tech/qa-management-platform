<?php

namespace App\Livewire\Projects;

use App\Actions\Projects\CreateProject;
use App\Models\Project;
use App\Models\User;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class CreateProjectForm extends Component
{
    public string $name = '';

    public string $code = '';

    public string $description = '';

    public string $startDate = '';

    public string $timezone = 'Asia/Kolkata';

    public function mount(): void
    {
        $this->authorize('create', Project::class);
    }

    public function save(CreateProject $action): mixed
    {
        $this->authorize('create', Project::class);
        $this->resetErrorBag();

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $project = $action->handle($actor, [
                'name' => $this->name,
                'code' => $this->code,
                'description' => $this->description,
                'start_date' => $this->startDate ?: null,
                'timezone' => $this->timezone,
            ]);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $mapped = $field === 'start_date' ? 'startDate' : $field;
                $this->addError($mapped, $messages[0]);
            }

            return null;
        }

        session()->flash('status', "Project {$project->name} ({$project->code}) created with D-18 default severities and priorities.");

        return redirect()->route('projects.index');
    }

    public function render(): View
    {
        $this->authorize('create', Project::class);

        return view('livewire.projects.create-project-form', [
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }
}

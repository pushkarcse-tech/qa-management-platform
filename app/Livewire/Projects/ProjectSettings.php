<?php

namespace App\Livewire\Projects;

use App\Actions\Projects\ManageProjectTaxonomy;
use App\Actions\Projects\UpdateProject;
use App\Models\Project;
use App\Models\User;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ProjectSettings extends Component
{
    public Project $project;

    public string $name = '';

    public string $description = '';

    public string $startDate = '';

    public string $timezone = 'Asia/Kolkata';

    // New taxonomy inputs
    public string $newModuleName = '';

    public string $newSeverityName = '';

    public string $newPriorityName = '';

    public string $newEnvironmentName = '';

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(Project $project): void
    {
        $this->authorize('update', $project);
        $this->project = $project;
        $this->name = $project->name;
        $this->description = $project->description ?? '';
        $this->startDate = $project->start_date?->toDateString() ?? '';
        $this->timezone = $project->timezone;
    }

    public function saveSettings(UpdateProject $action): void
    {
        $this->resetMessages();
        $this->authorize('update', $this->project);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $this->project = $action->handle($actor, $this->project, [
                'name' => $this->name,
                'description' => $this->description,
                'start_date' => $this->startDate ?: null,
                'timezone' => $this->timezone,
            ]);
            $this->feedbackMessage = 'Project settings updated.';
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $mapped = $field === 'start_date' ? 'startDate' : $field;
                $this->addError($mapped, $messages[0]);
            }
        }
    }

    public function addTaxonomy(string $type, ManageProjectTaxonomy $action): void
    {
        $this->resetMessages();
        $this->authorize('update', $this->project);

        $property = match ($type) {
            'module' => 'newModuleName',
            'severity' => 'newSeverityName',
            'priority' => 'newPriorityName',
            'environment' => 'newEnvironmentName',
            default => null,
        };

        if ($property === null) {
            return;
        }

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $action->addItem($actor, $this->project, $type, $this->{$property});
            $this->{$property} = '';
            $this->feedbackMessage = ucfirst($type).' added.';
        } catch (ValidationException $e) {
            $this->addError($property, collect($e->errors())->flatten()->first());
        }
    }

    public function toggleTaxonomy(string $type, int $itemId, ManageProjectTaxonomy $action): void
    {
        $this->resetMessages();
        $this->authorize('update', $this->project);

        /** @var User $actor */
        $actor = Auth::user();
        $action->toggleActive($actor, $this->project, $type, $itemId);
        $this->feedbackMessage = ucfirst($type).' status updated.';
    }

    public function render(): View
    {
        $this->authorize('update', $this->project);

        $this->project->load(['modules', 'severities', 'priorities', 'environments']);

        return view('livewire.projects.project-settings', [
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    private function resetMessages(): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->resetErrorBag();
    }
}

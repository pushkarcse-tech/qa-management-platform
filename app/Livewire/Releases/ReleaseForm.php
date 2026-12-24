<?php

namespace App\Livewire\Releases;

use App\Actions\Releases\ManageRelease;
use App\Models\Project;
use App\Models\Release;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ReleaseForm extends Component
{
    public Project $project;

    public ?Release $release = null;

    public string $name = '';

    public string $version = '';

    public string $description = '';

    public string $plannedReleaseDate = '';

    public function mount(Project $project, ?Release $release = null): void
    {
        $this->project = $project;
        $this->release = $release;

        if ($release !== null) {
            abort_unless((int) $release->project_id === (int) $project->getKey(), 404);
            $this->authorize('update', $release);
            $this->name = $release->name;
            $this->version = $release->version;
            $this->description = (string) ($release->description ?? '');
            $this->plannedReleaseDate = $release->planned_release_date?->format('Y-m-d') ?? '';
        } else {
            $this->authorize('create', [Release::class, $project]);
        }
    }

    public function save(ManageRelease $action): mixed
    {
        $this->resetErrorBag();
        $payload = [
            'name' => $this->name,
            'version' => $this->version,
            'description' => $this->description,
            'planned_release_date' => $this->plannedReleaseDate,
        ];

        try {
            if ($this->release !== null) {
                $this->authorize('update', $this->release);
                $saved = $action->update(Auth::user(), $this->release, $payload);
                session()->flash('status', "Release {$saved->version} updated.");
            } else {
                $this->authorize('create', [Release::class, $this->project]);
                $saved = $action->create(Auth::user(), $this->project, $payload);
                session()->flash('status', "Release {$saved->version} created.");
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $key = $field === 'planned_release_date' ? 'plannedReleaseDate' : $field;
                $this->addError($key, $messages[0]);
            }

            return null;
        }

        return redirect()->route('projects.releases.show', [$this->project, $saved]);
    }

    public function render(): View
    {
        if ($this->release !== null) {
            $this->authorize('update', $this->release);
        } else {
            $this->authorize('create', [Release::class, $this->project]);
        }

        return view('livewire.releases.release-form', [
            'isEditing' => $this->release !== null,
        ]);
    }
}

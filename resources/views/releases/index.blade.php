<x-layouts.app
    :title="$project->code.' Releases'"
    :breadcrumbs="[
        ['label' => 'Projects', 'url' => route('projects.index')],
        ['label' => $project->code, 'url' => route('projects.show', $project)],
        ['label' => 'Releases'],
    ]"
>
    <x-ui.page-header :title="$project->name.' — Releases'" description="Track version milestones, associated tickets, readiness, and release artifacts.">
        <x-slot:actions>
            <x-ui.button variant="secondary" size="sm" :href="route('projects.show', $project)">Back to project</x-ui.button>
            @can('create', [\App\Models\Release::class, $project])
                <x-ui.button size="sm" :href="route('projects.releases.create', $project)">New release</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <livewire:releases.release-index :project="$project" />
</x-layouts.app>
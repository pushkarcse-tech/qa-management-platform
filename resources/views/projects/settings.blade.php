<x-layouts.app
    :title="'Settings — '.$project->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code, 'url' => route('projects.show', $project)], ['label' => 'Settings']]"
>
    <x-ui.page-header
        :title="'Project Settings — '.$project->name"
        description="Manage project metadata, display timezone, modules, severities, priorities, and environments."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" size="sm" :href="route('projects.show', $project)">Back to project</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <livewire:projects.project-settings :project="$project" />
</x-layouts.app>

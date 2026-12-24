<x-layouts.app
    :title="'Members — '.$project->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code], ['label' => 'Members']]"
>
    <x-ui.page-header
        :title="'Members — '.$project->name.' ('.$project->code.')'"
        description="Manage scoped project memberships and roles. Removing a member immediately revokes access (D-26)."
    >
        <x-slot:actions>
            @can('view', $project)
                <x-ui.button variant="secondary" size="sm" :href="route('projects.show', $project)">Project overview</x-ui.button>
            @endcan
            <x-ui.button variant="secondary" size="sm" :href="route('projects.index')">All projects</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <livewire:projects.project-members-manager :project="$project" />
</x-layouts.app>

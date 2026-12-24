<x-layouts.app
    :title="'Testing Overview — '.$project->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code, 'url' => route('projects.show', $project)], ['label' => 'Testing']]"
>
    <x-ui.page-header
        :title="$project->name.' — Testing Overview'"
        description="Monitor test cases, assigned QA testers, and pending execution reviews."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" size="sm" :href="route('projects.show', $project)">Project overview</x-ui.button>
            <x-ui.button size="sm" :href="route('projects.tickets.index', $project)">Tickets</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <livewire:projects.project-testing-overview :project="$project" />
</x-layouts.app>

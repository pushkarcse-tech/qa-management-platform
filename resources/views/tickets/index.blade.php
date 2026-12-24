<x-layouts.app
    :title="'Tickets — '.$project->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code, 'url' => route('projects.show', $project)], ['label' => 'Tickets']]"
>
    <x-ui.page-header
        :title="$project->name.' Tickets'"
        :description="'Track defects and workflow transitions for '.$project->code.'.'"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" size="sm" :href="route('projects.show', $project)">Project overview</x-ui.button>
            @can('create', [\App\Models\Ticket::class, $project])
                <x-ui.button size="sm" :href="route('projects.tickets.create', $project)">New ticket</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>
    <livewire:tickets.ticket-index :project="$project" />
</x-layouts.app>

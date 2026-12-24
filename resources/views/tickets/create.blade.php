<x-layouts.app
    :title="'New Ticket — '.$project->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code, 'url' => route('projects.show', $project)], ['label' => 'Tickets', 'url' => route('projects.tickets.index', $project)], ['label' => 'New']]"
>
    <x-ui.page-header
        title="Raise a Ticket"
        :description="'Report a software defect under '.$project->name.' ('.$project->code.').'"
    />
    <livewire:tickets.ticket-form :project="$project" />
</x-layouts.app>

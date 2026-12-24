<x-layouts.app
    :title="$ticket->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code, 'url' => route('projects.show', $project)], ['label' => 'Tickets', 'url' => route('projects.tickets.index', $project)], ['label' => $ticket->code]]"
>
    <livewire:tickets.ticket-detail :project="$project" :ticket="$ticket" />
</x-layouts.app>

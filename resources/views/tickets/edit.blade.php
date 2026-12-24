<x-layouts.app
    :title="'Edit '.$ticket->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code, 'url' => route('projects.show', $project)], ['label' => 'Tickets', 'url' => route('projects.tickets.index', $project)], ['label' => $ticket->code, 'url' => route('projects.tickets.show', [$project, $ticket])], ['label' => 'Edit']]"
>
    <x-ui.page-header
        :title="'Edit '.$ticket->code"
        description="Core reproduction fields remain editable only while Open or Pending Approval (D-07)."
    />
    <livewire:tickets.ticket-form :project="$project" :ticket="$ticket" />
</x-layouts.app>

<x-layouts.app
    :title="'New Test Case — '.$ticket->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code, 'url' => route('projects.show', $project)], ['label' => $ticket->code, 'url' => route('projects.tickets.show', [$project, $ticket])], ['label' => 'New Test Case']]"
>
    <x-ui.page-header
        :title="'Create Test Case for '.$ticket->code"
        :description="$ticket->title"
    />
    <livewire:test-cases.test-case-form :project="$project" :ticket="$ticket" />
</x-layouts.app>

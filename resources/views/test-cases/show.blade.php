<x-layouts.app
    :title="$testCase->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code, 'url' => route('projects.show', $project)], ['label' => $testCase->ticket?->code ?? 'Ticket', 'url' => route('projects.tickets.show', [$project, $testCase->ticket_id])], ['label' => $testCase->code]]"
>
    <livewire:test-cases.test-case-detail :project="$project" :testCase="$testCase" />
</x-layouts.app>

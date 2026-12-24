<x-layouts.app
    :title="'Edit '.$testCase->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code, 'url' => route('projects.show', $project)], ['label' => $testCase->code, 'url' => route('projects.test-cases.show', [$project, $testCase])], ['label' => 'Edit']]"
>
    <x-ui.page-header
        :title="'Edit '.$testCase->code"
        :description="'Associated with ticket '.$testCase->ticket?->code"
    />
    <livewire:test-cases.test-case-form :project="$project" :testCase="$testCase" />
</x-layouts.app>

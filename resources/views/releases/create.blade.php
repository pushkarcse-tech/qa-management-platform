<x-layouts.app
    :title="'New Release — '.$project->code"
    :breadcrumbs="[
        ['label' => 'Projects', 'url' => route('projects.index')],
        ['label' => $project->code, 'url' => route('projects.show', $project)],
        ['label' => 'Releases', 'url' => route('projects.releases.index', $project)],
        ['label' => 'New'],
    ]"
>
    <x-ui.page-header title="Create Release" :description="'Define a new version milestone for '.$project->name.'.'" />
    <livewire:releases.release-form :project="$project" />
</x-layouts.app>
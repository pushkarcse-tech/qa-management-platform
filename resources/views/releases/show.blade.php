<x-layouts.app
    :title="$release->version.' — '.$project->code"
    :breadcrumbs="[
        ['label' => 'Projects', 'url' => route('projects.index')],
        ['label' => $project->code, 'url' => route('projects.show', $project)],
        ['label' => 'Releases', 'url' => route('projects.releases.index', $project)],
        ['label' => $release->version],
    ]"
>
    <livewire:releases.release-detail :project="$project" :release="$release" />
</x-layouts.app>
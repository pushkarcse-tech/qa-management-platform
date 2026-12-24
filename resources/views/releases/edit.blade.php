<x-layouts.app
    :title="'Edit '.$release->version.' — '.$project->code"
    :breadcrumbs="[
        ['label' => 'Projects', 'url' => route('projects.index')],
        ['label' => $project->code, 'url' => route('projects.show', $project)],
        ['label' => 'Releases', 'url' => route('projects.releases.index', $project)],
        ['label' => $release->version, 'url' => route('projects.releases.show', [$project, $release])],
        ['label' => 'Edit'],
    ]"
>
    <x-ui.page-header :title="'Edit Release '.$release->version" :description="'Update milestone details for '.$project->name.'.'" />
    <livewire:releases.release-form :project="$project" :release="$release" />
</x-layouts.app>
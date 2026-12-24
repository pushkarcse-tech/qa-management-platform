<x-layouts.app
    :title="'Chat — '.$project->code"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code, 'url' => route('projects.show', $project)], ['label' => 'Chat']]"
>
    <x-ui.page-header
        :title="$project->name.' — Project Chat'"
        description="Simple plain-text team discussion scoped to active project members (D-14 / D-14b)."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" size="sm" :href="route('projects.show', $project)">Project overview</x-ui.button>
            <x-ui.button variant="secondary" size="sm" :href="route('chat.index')">All chats</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <livewire:chat.project-chat :project="$project" />
</x-layouts.app>

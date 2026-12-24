<x-layouts.app
    :title="$project->code.' Attachments'"
    :breadcrumbs="[
        ['label' => 'Projects', 'url' => route('projects.index')],
        ['label' => $project->code, 'url' => route('projects.show', $project)],
        ['label' => 'Attachments'],
    ]"
>
    <x-ui.page-header
        :title="$project->name.' — Project Attachments'"
        description="Shared project specifications, test plans, and QA documentation stored privately."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" size="sm" :href="route('projects.show', $project)">Back to project</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <livewire:attachments.attachment-manager
        :project="$project"
        :attachable-type="\App\Models\Attachment::TYPE_PROJECT"
        :attachable-id="$project->id"
        heading="Project Documents"
    />
</x-layouts.app>
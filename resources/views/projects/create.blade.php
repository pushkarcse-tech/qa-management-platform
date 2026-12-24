<x-layouts.app title="Create Project" :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => 'Create']]">
    <x-ui.page-header
        title="Create Project"
        description="Create a new project with default D-18 severities, priorities, and environments."
    />
    <livewire:projects.create-project-form />
</x-layouts.app>

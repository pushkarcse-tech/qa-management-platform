<x-layouts.app title="Projects" :breadcrumbs="[['label' => 'Workspace'], ['label' => 'Projects']]">
    <x-ui.page-header
        title="Projects"
        description="Projects you belong to, or metadata-only administration access where authorized."
    />
    <livewire:projects.project-index />
</x-layouts.app>

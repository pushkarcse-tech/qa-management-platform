<x-layouts.app title="My Test Cases" :breadcrumbs="[['label' => 'Workspace'], ['label' => 'My Test Cases']]">
    <x-ui.page-header
        title="My Test Cases"
        description="Test cases currently assigned to you across active projects."
    />
    <livewire:test-cases.my-test-cases />
</x-layouts.app>

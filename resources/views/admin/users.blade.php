<x-layouts.app title="User Management" :breadcrumbs="[['label' => 'Administration'], ['label' => 'User Management']]">
    <x-ui.page-header
        title="User Management"
        description="Invite organization members by email, manage active status, and assign global roles."
    />
    <livewire:admin.user-manager />
</x-layouts.app>

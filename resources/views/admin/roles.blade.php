<x-layouts.app title="Roles & Permissions" :breadcrumbs="[['label' => 'Administration'], ['label' => 'Roles & Permissions']]">
    <x-ui.page-header
        title="Roles & Permissions"
        description="Review global administrative roles, reusable project-template roles, and the D-05 bypass allowlist."
    />
    <livewire:admin.role-overview />
</x-layouts.app>

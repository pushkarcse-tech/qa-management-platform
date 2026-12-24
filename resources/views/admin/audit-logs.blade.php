<x-layouts.app title="Audit Trail" :breadcrumbs="[['label' => 'Administration'], ['label' => 'Audit Trail']]">
    <x-ui.page-header
        title="Audit Trail"
        description="Append-only record of authentication, invitation, role, and privileged access events."
    />
    <livewire:admin.audit-log-viewer />
</x-layouts.app>
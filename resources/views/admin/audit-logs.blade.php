<x-layouts.app title="Audit Logs" :breadcrumbs="[['label' => 'Administration'], ['label' => 'Audit Logs']]">
    <x-ui.page-header
        title="Audit Logs"
        description="Append-only record of authentication, invitation, role, and privileged bypass events."
    />
    <livewire:admin.audit-log-viewer />
</x-layouts.app>

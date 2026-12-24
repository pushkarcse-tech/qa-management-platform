<x-layouts.app title="Notifications" :breadcrumbs="[['label' => 'Workspace'], ['label' => 'Notifications']]">
    <x-ui.page-header title="Notifications" description="In-app workflow updates scoped strictly to your active projects and roles." />
    <livewire:notifications.notification-inbox />
</x-layouts.app>
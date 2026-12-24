<x-layouts.app title="Tickets" :breadcrumbs="[['label' => 'Workspace'], ['label' => 'Tickets']]">
    <x-ui.page-header
        title="Tickets"
        description="Tickets across active projects where you hold ticket viewing permission."
    />
    <livewire:tickets.ticket-index />
</x-layouts.app>

<x-layouts.app title="Approvals" :breadcrumbs="[['label' => 'Workspace'], ['label' => 'Approvals']]">
    <x-ui.page-header
        title="Approval Inbox"
        description="Review submitted tickets before testing begins. Creators cannot approve their own tickets."
    />
    <livewire:approvals.approval-inbox />
</x-layouts.app>

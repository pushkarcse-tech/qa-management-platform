<x-layouts.app title="Project Chat" :breadcrumbs="[['label' => 'Workspace'], ['label' => 'Project Chat']]">
    <x-ui.page-header
        title="Project Chat"
        description="Select a project group conversation to collaborate with active members."
    />

    <x-ui.card :padded="false">
        <div class="divide-y divide-line">
            @forelse ($channels as $channel)
                <a href="{{ route('projects.chat', $channel['project']) }}" class="flex items-center justify-between gap-4 px-5 py-4 hover:bg-slate-50/70">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-medium text-slate-900">{{ $channel['project']->name }}</span>
                            <x-ui.badge variant="primary" mono>{{ $channel['project']->code }}</x-ui.badge>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">Project group discussion</p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($channel['unread'] > 0)
                            <x-ui.badge variant="danger" dot>{{ $channel['unread'] }} unread</x-ui.badge>
                        @else
                            <span class="text-xs text-slate-400">Up to date</span>
                        @endif
                    </div>
                </a>
            @empty
                <x-ui.empty-state
                    title="No active project chats"
                    description="You will see group discussions here once added to a project with chat access."
                />
            @endforelse
        </div>
    </x-ui.card>
</x-layouts.app>

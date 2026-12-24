<div class="space-y-4">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">Your Notifications</h3>
            <p class="text-xs text-slate-500 tabular-nums">{{ $unreadCount }} unread</p>
        </x-slot:header>
        <x-slot:actions>
            <select
                wire:model.live="filter"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                <option value="all">All</option>
                <option value="unread">Unread only</option>
            </select>
            @if ($unreadCount > 0)
                <x-ui.button variant="secondary" size="xs" wire:click="markAllRead">Mark all read</x-ui.button>
            @endif
        </x-slot:actions>

        <div class="divide-y divide-line">
            @forelse ($notifications as $n)
                @php($data = $n->data)
                <div class="flex flex-col gap-2 px-5 py-3.5 text-xs sm:flex-row sm:items-start sm:justify-between {{ $n->read_at === null ? 'bg-brand-50/35' : 'bg-white' }}">
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($n->read_at === null)
                                <span class="h-2 w-2 rounded-full bg-brand-600"></span>
                            @endif
                            <a href="{{ $data['url'] ?? route('home') }}" wire:click="markRead('{{ $n->id }}')" class="text-sm font-medium text-slate-900 hover:text-brand-600">
                                {{ $data['title'] ?? 'Workflow update' }}
                            </a>
                            @if (! empty($data['project_code']))
                                <x-ui.badge variant="neutral" mono>{{ $data['project_code'] }}</x-ui.badge>
                            @endif
                        </div>
                        @if (! empty($data['body']))
                            <p class="text-slate-600">{{ $data['body'] }}</p>
                        @endif
                        <div class="tabular-nums text-[11px] text-slate-400">
                            {{ $n->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, H:i') }} IST
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        @if (! empty($data['url']))
                            <x-ui.button variant="secondary" size="xs" :href="$data['url']" wire:click="markRead('{{ $n->id }}')">Open</x-ui.button>
                        @endif
                        @if ($n->read_at === null)
                            <x-ui.button variant="ghost" size="xs" wire:click="markRead('{{ $n->id }}')">Mark read</x-ui.button>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.empty-state
                    title="{{ $filter === 'unread' ? 'You are all caught up' : 'No notifications yet' }}"
                    description="Ticket reviews, assignments, execution feedback, releases, and chat alerts will appear here."
                />
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <x-slot:footer>{{ $notifications->links() }}</x-slot:footer>
        @endif
    </x-ui.card>
</div>
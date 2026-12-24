<div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false" wire:poll.15s.visible>
    <button
        type="button"
        x-on:click="open = !open"
        class="relative flex h-8 w-8 items-center justify-center rounded-[8px] border-[1.5px] border-[#1a1a1a] bg-white text-[#1a1a1a] shadow-[2px_2px_0_#1a1a1a] hover:bg-[#f5f5f5]"
        aria-label="Notifications"
        aria-haspopup="true"
        :aria-expanded="open.toString()"
    >
        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute -right-1.5 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-[4px] border border-[#1a1a1a] bg-red-600 px-1 text-[9px] font-bold leading-none text-white tabular-nums">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        x-on:click.outside="open = false"
        class="manga-panel fixed right-3 top-16 z-50 w-[calc(100vw-1.5rem)] max-w-sm overflow-hidden sm:absolute sm:right-0 sm:top-auto sm:mt-2 sm:w-80"
    >
        <div class="manga-screentone flex items-center justify-between border-b-2 border-[#1a1a1a] px-3.5 py-2.5">
            <span class="text-xs font-bold uppercase tracking-wide text-[#1a1a1a]">Notifications @if($unreadCount > 0)<span class="ml-1 tabular-nums">({{ $unreadCount }})</span>@endif</span>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllRead" class="text-[11px] font-bold text-[#1a1a1a] underline">Mark all read</button>
            @endif
        </div>

        <div class="max-h-80 divide-y divide-line overflow-y-auto">
            @forelse ($latest as $n)
                @php($data = $n->data)
                <div class="px-3.5 py-2.5 text-xs {{ $n->read_at === null ? 'bg-brand-50/40' : 'bg-white' }}">
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ $data['url'] ?? route('notifications.index') }}" wire:click="markRead('{{ $n->id }}')" class="min-w-0 flex-1">
                            <div class="font-medium text-slate-900">{{ $data['title'] ?? 'Notification' }}</div>
                            @if (! empty($data['body']))
                                <div class="mt-0.5 line-clamp-2 text-[11px] text-slate-600">{{ $data['body'] }}</div>
                            @endif
                            <div class="mt-1 text-[10px] tabular-nums text-slate-400">
                                @if (! empty($data['project_code']))<span class="font-mono">{{ $data['project_code'] }}</span> · @endif
                                {{ $n->created_at?->setTimezone('Asia/Kolkata')->diffForHumans() }}
                            </div>
                        </a>
                        @if ($n->read_at === null)
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-brand-600" title="Unread"></span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-3.5 py-6 text-center text-xs text-slate-400">No notifications yet.</div>
            @endforelse
        </div>

        <div class="border-t border-line bg-slate-50 px-3.5 py-2 text-center">
            <a href="{{ route('notifications.index') }}" class="text-xs font-medium text-brand-600 hover:underline">View all notifications</a>
        </div>
    </div>
</div>
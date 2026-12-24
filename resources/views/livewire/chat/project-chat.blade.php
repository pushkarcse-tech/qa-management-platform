<div class="space-y-4" wire:poll.5s.visible="pollMessages">
    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">{{ $project->name }} Group Chat</h3>
            <p class="text-xs text-slate-500">
                Showing messages since <span class="tabular-nums">{{ $membership->history_access_from->setTimezone($project->timezone)->format('d M Y, H:i') }}</span>.
                Plain text only; refreshes every 5s.
            </p>
        </x-slot:header>

        <div class="manga-canvas max-h-[480px] space-y-3 overflow-y-auto p-5">
            @forelse ($messages as $message)
                @php($isMine = (int) $message->sender_id === (int) auth()->id())
                <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-lg rounded-[8px] border-[1.5px] border-[#1a1a1a] px-3.5 py-2.5 text-sm {{ $isMine ? 'bg-[#1a1a1a] text-white shadow-[3px_3px_0_#cccccc]' : 'bg-white text-[#1a1a1a] shadow-[3px_3px_0_#1a1a1a]' }}">
                        <div class="flex items-center justify-between gap-4 text-[11px]">
                            <span class="font-bold uppercase tracking-wide {{ $isMine ? 'text-[#e5e5e5]' : 'text-[#1a1a1a]' }}">{{ $isMine ? 'You' : ($message->sender?->name ?? 'Member') }}</span>
                            <span class="font-mono tabular-nums {{ $isMine ? 'text-[#cccccc]' : 'text-[#525252]' }}">{{ $message->created_at?->setTimezone($project->timezone)->format('d M, H:i') }}</span>
                        </div>

                        <div class="mt-1 whitespace-pre-line break-words">{{ $message->body }}</div>

                        @if ($message->ticket && $canViewTickets && (int) $message->ticket->project_id === (int) $project->id)
                            <div class="mt-2">
                                <a
                                    href="{{ route('projects.tickets.show', [$project, $message->ticket]) }}"
                                    class="inline-flex items-center gap-1 rounded-[4px] border border-[#1a1a1a] bg-white px-2 py-0.5 font-mono text-[11px] font-bold text-[#1a1a1a] hover:bg-[#f5f5f5]"
                                >
                                    #{{ $message->ticket->code }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.empty-state
                    title="No messages in your current membership period"
                    description="Start the conversation with your project team below."
                />
            @endforelse
        </div>

        @if ($canSend)
            <x-slot:footer>
                <form wire:submit="send" class="space-y-2.5">
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input
                            type="text"
                            wire:model="body"
                            maxlength="2000"
                            placeholder="Write a plain-text message..."
                            required
                            class="min-w-0 flex-1 rounded-[8px] border-[1.5px] border-[#1a1a1a] bg-white px-3 py-2 text-sm text-[#1a1a1a] placeholder:text-[#737373] focus:outline-none focus:shadow-[2px_2px_0_#1a1a1a]"
                        >

                        @if ($projectTickets->isNotEmpty())
                            <select
                                wire:model="ticketId"
                                class="rounded-[8px] border-[1.5px] border-[#1a1a1a] bg-white px-3 py-2 text-xs font-medium text-[#1a1a1a] focus:outline-none focus:shadow-[2px_2px_0_#1a1a1a] sm:w-44"
                            >
                                <option value="">No ticket ref</option>
                                @foreach ($projectTickets as $ref)
                                    <option value="{{ $ref->id }}">#{{ $ref->code }}</option>
                                @endforeach
                            </select>
                        @endif

                        <x-ui.button type="submit" wire:loading.attr="disabled">Send</x-ui.button>
                    </div>
                </form>
            </x-slot:footer>
        @endif
    </x-ui.card>
</div>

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

        <div class="max-h-[480px] space-y-3 overflow-y-auto bg-slate-50/40 p-5">
            @forelse ($messages as $message)
                @php($isMine = (int) $message->sender_id === (int) auth()->id())
                <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-lg rounded-lg border px-3.5 py-2.5 text-sm shadow-[0_1px_1px_rgba(15,23,42,0.02)] {{ $isMine ? 'border-brand-200 bg-brand-50 text-slate-900' : 'border-line bg-white text-slate-800' }}">
                        <div class="flex items-center justify-between gap-4 text-[11px]">
                            <span class="font-semibold text-slate-700">{{ $isMine ? 'You' : ($message->sender?->name ?? 'Member') }}</span>
                            <span class="tabular-nums text-slate-400">{{ $message->created_at?->setTimezone($project->timezone)->format('d M, H:i') }}</span>
                        </div>

                        <div class="mt-1 whitespace-pre-line break-words">{{ $message->body }}</div>

                        @if ($message->ticket && $canViewTickets && (int) $message->ticket->project_id === (int) $project->id)
                            <div class="mt-2">
                                <a
                                    href="{{ route('projects.tickets.show', [$project, $message->ticket]) }}"
                                    class="inline-flex items-center gap-1 rounded bg-white px-2 py-0.5 font-mono text-[11px] font-medium text-brand-700 ring-1 ring-inset ring-brand-200 hover:bg-brand-50"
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
                            class="min-w-0 flex-1 rounded-md border border-line-strong bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                        >

                        @if ($projectTickets->isNotEmpty())
                            <select
                                wire:model="ticketId"
                                class="rounded-md border border-line-strong bg-white px-3 py-2 text-xs text-slate-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-44"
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

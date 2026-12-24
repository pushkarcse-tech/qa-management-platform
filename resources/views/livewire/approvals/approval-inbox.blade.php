<div class="space-y-4">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    <x-ui.card>
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">Review Decision Note</h3>
            <p class="text-xs text-slate-500">Mandatory when rejecting or sending back a ticket for clarification.</p>
        </x-slot:header>
        <x-ui.input
            wire:model="decisionComment"
            placeholder="Optional for Approve, mandatory for Reject or Send Back..."
        />
    </x-ui.card>

    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">Tickets Queue</h3>
            <p class="text-xs text-slate-500 tabular-nums">{{ $tickets->total() }} {{ \Illuminate\Support\Str::plural('ticket', $tickets->total()) }}</p>
        </x-slot:header>
        <x-slot:actions>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search code or title..."
                class="w-full rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-44"
            >
            <select
                wire:model.live="projectFilter"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                <option value="">All projects</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}">{{ $project->code }} — {{ $project->name }}</option>
                @endforeach
            </select>
            <select
                wire:model.live="reviewStatusFilter"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                @foreach ($reviewStatuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
                <option value="all">All review statuses</option>
            </select>
            @if ($hasActiveFilters)
                <x-ui.button variant="ghost" size="xs" wire:click="resetFilters">Reset</x-ui.button>
            @endif
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Ticket</th>
                        <th class="px-5 py-2.5">Project</th>
                        <th class="px-5 py-2.5">Severity / Priority</th>
                        <th class="px-5 py-2.5">Raised By</th>
                        <th class="px-5 py-2.5">Review State</th>
                        <th class="px-5 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @forelse ($tickets as $ticket)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <a href="{{ route('projects.tickets.show', [$ticket->project_id, $ticket->id]) }}" class="group block">
                                    <span class="font-mono font-medium text-brand-600 group-hover:underline">{{ $ticket->code }}</span>
                                    <span class="block text-sm font-medium text-slate-900">{{ $ticket->title }}</span>
                                </a>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-600">{{ $ticket->project?->code }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-700">
                                {{ $ticket->severity?->name ?? '—' }} / {{ $ticket->priority?->name ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">
                                <div>{{ $ticket->raiser?->name ?? '—' }}</div>
                                <div class="text-[11px] tabular-nums text-slate-400">{{ $ticket->raised_at?->setTimezone($ticket->project?->timezone ?? 'Asia/Kolkata')->format('d M Y, H:i') }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <x-ui.badge :variant="$ticket->review_status->badgeVariant()" dot>{{ $ticket->review_status->label() }}</x-ui.badge>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @if ($ticket->review_status === \App\Enums\TicketReviewStatus::PENDING_REVIEW)
                                    @if ((int) $ticket->raised_by === $actorId)
                                        <span class="text-[11px] text-amber-700">Self-review blocked</span>
                                    @else
                                        <div class="inline-flex items-center gap-1.5">
                                            <x-ui.button size="xs" wire:click="decide({{ $ticket->id }}, 'approved')">Approve</x-ui.button>
                                            <x-ui.button variant="secondary" size="xs" wire:click="decide({{ $ticket->id }}, 'sent_back')">Clarify</x-ui.button>
                                            <x-ui.button variant="danger-outline" size="xs" wire:click="decide({{ $ticket->id }}, 'rejected')">Reject</x-ui.button>
                                        </div>
                                    @endif
                                @else
                                    <x-ui.button variant="ghost" size="xs" :href="route('projects.tickets.show', [$ticket->project_id, $ticket->id])">View</x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state title="No tickets in this queue" description="There are no tickets matching your current review status filter." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <x-slot:footer>{{ $tickets->links() }}</x-slot:footer>
        @endif
    </x-ui.card>
</div>

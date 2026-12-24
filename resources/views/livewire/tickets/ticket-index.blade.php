<div class="space-y-4">
    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">{{ $project ? $project->code.' Tickets' : 'Authorized Tickets' }}</h3>
            <p class="text-xs text-slate-500 tabular-nums">{{ $tickets->total() }} {{ \Illuminate\Support\Str::plural('ticket', $tickets->total()) }}</p>
        </x-slot:header>
        <x-slot:actions>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search code or title..."
                class="w-full rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-48"
            >
            <select
                wire:model.live="statusFilter"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
            @if ($project && $severities->isNotEmpty())
                <select
                    wire:model.live="severityFilter"
                    class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                >
                    <option value="">All severities</option>
                    @foreach ($severities as $severity)
                        <option value="{{ $severity->id }}">{{ $severity->name }}</option>
                    @endforeach
                </select>
            @endif
            <select
                wire:model.live="reviewStatusFilter"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                <option value="">All reviews</option>
                @foreach ($reviewStatuses as $review)
                    <option value="{{ $review->value }}">{{ $review->label() }}</option>
                @endforeach
            </select>
            <select
                wire:model.live="assigneeFilter"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                <option value="">Anyone</option>
                <option value="me">Assigned to me</option>
                <option value="unassigned">Unassigned</option>
            </select>
            <select
                wire:model.live="sort"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                <option value="updated_desc">Newest updated</option>
                <option value="created_desc">Newest created</option>
                <option value="created_asc">Oldest created</option>
                <option value="code_asc">Code A–Z</option>
                <option value="code_desc">Code Z–A</option>
                <option value="status_asc">Status</option>
            </select>
            @if ($hasActiveFilters)
                <x-ui.button variant="ghost" size="xs" wire:click="resetFilters">Reset</x-ui.button>
            @endif
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Ticket</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Severity / Priority</th>
                        <th class="px-5 py-2.5">Assigned Tester</th>
                        <th class="px-5 py-2.5">Raised By</th>
                        <th class="px-5 py-2.5">Updated</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @forelse ($tickets as $item)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <a href="{{ route('projects.tickets.show', [$item->project_id, $item->id]) }}" class="group block">
                                    <span class="font-mono text-xs font-medium text-brand-600 group-hover:underline">{{ $item->code }}</span>
                                    <span class="block text-sm font-medium text-slate-900 group-hover:text-brand-700">{{ $item->title }}</span>
                                </a>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <div class="flex flex-col items-start gap-1">
                                    <x-ui.badge :variant="$item->status->badgeVariant()" dot>{{ $item->status->label() }}</x-ui.badge>
                                    @if ($item->review_status)
                                        <x-ui.badge :variant="$item->review_status->badgeVariant()">{{ $item->review_status->label() }}</x-ui.badge>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-700">
                                <div>{{ $item->severity?->name ?? '—' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $item->priority?->name ?? '—' }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-700">
                                {{ $item->assignee?->name ?? 'Unassigned' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-600">
                                {{ $item->raiser?->name ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs tabular-nums text-slate-500">
                                {{ $item->updated_at?->setTimezone($item->project?->timezone ?? 'Asia/Kolkata')->format('d M Y, H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state
                                    title="{{ $hasAuthorizedProjects ? 'No tickets found' : 'No ticket access yet' }}"
                                    description="{{ $hasAuthorizedProjects ? 'No defects match your current filters.' : 'Join a project with ticket viewing permission to browse tickets.' }}"
                                >
                                    @if ($canCreate && $project)
                                        <x-slot:action>
                                            <x-ui.button size="sm" :href="route('projects.tickets.create', $project)">New ticket</x-ui.button>
                                        </x-slot:action>
                                    @endif
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <x-slot:footer>
                {{ $tickets->links() }}
            </x-slot:footer>
        @endif
    </x-ui.card>
</div>

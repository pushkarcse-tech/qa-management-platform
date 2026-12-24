<div class="space-y-4">
    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">{{ $project->code }} Releases</h3>
            <p class="text-xs text-slate-500 tabular-nums">{{ $releases->total() }} {{ \Illuminate\Support\Str::plural('release', $releases->total()) }}</p>
        </x-slot:header>
        <x-slot:actions>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search version or name..."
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
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Version / Release</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Planned Date</th>
                        <th class="px-5 py-2.5">Tickets</th>
                        <th class="px-5 py-2.5">Readiness</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @forelse ($releases as $rel)
                        @php($rd = $readinessMap[$rel->id])
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <a href="{{ route('projects.releases.show', [$project, $rel]) }}" class="group block">
                                    <span class="font-mono font-semibold text-brand-600 group-hover:underline">{{ $rel->version }}</span>
                                    <span class="block text-sm font-medium text-slate-900">{{ $rel->name }}</span>
                                </a>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <x-ui.badge :variant="$rel->status->badgeVariant()" dot>{{ $rel->status->label() }}</x-ui.badge>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 tabular-nums text-slate-600">
                                {{ $rel->planned_release_date?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 tabular-nums text-slate-700">
                                {{ $rel->tickets_count }} ({{ $rd['closed'] }} closed)
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-20 overflow-hidden rounded-[3px] border border-[#1a1a1a] bg-[#f5f5f5]">
                                        <div class="h-full bg-[#1a1a1a]" style="width: {{ $rd['readinessPercent'] }}%"></div>
                                    </div>
                                    <span class="tabular-nums text-slate-700">{{ $rd['readinessPercent'] }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ui.empty-state title="No releases yet" description="Create a release milestone to group tickets, track readiness, and store release documents." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($releases->hasPages())
            <x-slot:footer>{{ $releases->links() }}</x-slot:footer>
        @endif
    </x-ui.card>
</div>
<div class="space-y-4">
    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">Assigned to Me</h3>
            <p class="text-xs text-slate-500 tabular-nums">{{ $testCases->total() }} {{ \Illuminate\Support\Str::plural('case', $testCases->total()) }}</p>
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
            @if ($hasActiveFilters)
                <x-ui.button variant="ghost" size="xs" wire:click="resetFilters">Reset</x-ui.button>
            @endif
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Test Case</th>
                        <th class="px-5 py-2.5">Project / Ticket</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Latest Run</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @forelse ($testCases as $case)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <a href="{{ route('projects.test-cases.show', [$case->project_id, $case->id]) }}" class="group block">
                                    <span class="font-mono font-medium text-brand-600 group-hover:underline">{{ $case->code }}</span>
                                    <span class="block text-sm font-medium text-slate-900">{{ $case->title }}</span>
                                </a>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">
                                <span class="font-mono">{{ $case->project?->code }}</span>
                                <span class="mx-1 text-slate-300">/</span>
                                <span class="font-mono">{{ $case->ticket?->code }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <x-ui.badge :variant="$case->status->badgeVariant()" dot>{{ $case->status->label() }}</x-ui.badge>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                @if ($case->latestExecution)
                                    <x-ui.badge :variant="$case->latestExecution->result->badgeVariant()">
                                        #{{ $case->latestExecution->execution_no }} {{ $case->latestExecution->result->label() }}
                                    </x-ui.badge>
                                @else
                                    <span class="text-slate-400">Ready to run</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <x-ui.empty-state title="No test cases assigned" description="Test cases assigned to you by a QA Manager will appear here." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($testCases->hasPages())
            <x-slot:footer>{{ $testCases->links() }}</x-slot:footer>
        @endif
    </x-ui.card>
</div>

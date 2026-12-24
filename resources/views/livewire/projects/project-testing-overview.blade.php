<div class="space-y-6">
    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-ui.stat label="Total test cases" :value="$stats['total']" />
        <x-ui.stat label="Accepted" :value="$stats['accepted']" />
        <x-ui.stat label="Pending reviews" :value="$stats['pendingReviews']" />
        <x-ui.stat label="Failed" :value="$stats['failed']" />
        <x-ui.stat label="Blocked" :value="$stats['blocked']" />
    </dl>

    @if ($pendingExecutions->isNotEmpty())
        <x-ui.card :padded="false">
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">Pending Execution Reviews</h3>
                <p class="text-xs text-slate-500">Submitted runs awaiting QA Manager review (self-approval is blocked).</p>
            </x-slot:header>
            <div class="divide-y divide-line">
                @foreach ($pendingExecutions as $exec)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-xs">
                        <div class="min-w-0">
                            <a href="{{ route('projects.test-cases.show', [$project, $exec->testCase]) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                <span class="font-mono text-brand-600">{{ $exec->testCase?->code }}</span>
                                #{{ $exec->execution_no }} — {{ $exec->testCase?->title }}
                            </a>
                            <div class="mt-0.5 text-slate-500">
                                Executed by {{ $exec->executor?->name ?? 'Tester' }} · {{ $exec->executed_at?->setTimezone($project->timezone)->format('d M Y, H:i') }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ui.badge :variant="$exec->result->badgeVariant()" dot>{{ $exec->result->label() }}</x-ui.badge>
                            <x-ui.button variant="secondary" size="xs" :href="route('projects.test-cases.show', [$project, $exec->testCase])">Review</x-ui.button>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    @if (count($workload) > 0)
        <x-ui.card :padded="false">
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">QA Tester Workload</h3>
                <p class="text-xs text-slate-500">Many-to-one test case assignments across this project.</p>
            </x-slot:header>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5">QA Tester</th>
                            <th class="px-5 py-2.5">Assigned</th>
                            <th class="px-5 py-2.5">Pending</th>
                            <th class="px-5 py-2.5">Failed / Blocked</th>
                            <th class="px-5 py-2.5">Accepted</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-white">
                        @foreach ($workload as $row)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-2.5">
                                    <button
                                        type="button"
                                        wire:click="$set('testerFilter', '{{ $row['tester']->id }}')"
                                        class="text-left font-medium text-brand-600 hover:underline"
                                    >
                                        {{ $row['tester']->name }}
                                    </button>
                                    <span class="ml-1 text-slate-400">{{ $row['tester']->email }}</span>
                                </td>
                                <td class="px-5 py-2.5 font-semibold tabular-nums text-slate-900">{{ $row['total'] }}</td>
                                <td class="px-5 py-2.5 tabular-nums text-slate-700">{{ $row['pending'] }}</td>
                                <td class="px-5 py-2.5 tabular-nums text-red-600">{{ $row['failedBlocked'] }}</td>
                                <td class="px-5 py-2.5 tabular-nums text-emerald-700">{{ $row['accepted'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif

    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">All Project Test Cases</h3>
        </x-slot:header>
        <x-slot:actions>
            <select
                wire:model.live="testerFilter"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                <option value="">All testers</option>
                <option value="unassigned">Unassigned</option>
                @foreach ($testers as $tester)
                    <option value="{{ $tester->id }}">{{ $tester->name }}</option>
                @endforeach
            </select>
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
                        <th class="px-5 py-2.5">Test Case</th>
                        <th class="px-5 py-2.5">Ticket</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Assigned Tester</th>
                        <th class="px-5 py-2.5">Latest Run</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @forelse ($testCases as $case)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <a href="{{ route('projects.test-cases.show', [$project, $case]) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                    <span class="font-mono text-brand-600">{{ $case->code }}</span>
                                    <span class="block text-sm">{{ $case->title }}</span>
                                </a>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-600">
                                <a href="{{ route('projects.tickets.show', [$project, $case->ticket_id]) }}" class="hover:text-brand-600">{{ $case->ticket?->code }}</a>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <x-ui.badge :variant="$case->status->badgeVariant()" dot>{{ $case->status->label() }}</x-ui.badge>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-700">{{ $case->assignedTester?->name ?? 'Unassigned' }}</td>
                            <td class="whitespace-nowrap px-5 py-3">
                                @if ($case->latestExecution)
                                    <x-ui.badge :variant="$case->latestExecution->result->badgeVariant()">
                                        #{{ $case->latestExecution->execution_no }} {{ $case->latestExecution->result->label() }}
                                    </x-ui.badge>
                                @else
                                    <span class="text-slate-400">Not run</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ui.empty-state title="No test cases found" description="Create test cases from a ticket detail page to start testing." />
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

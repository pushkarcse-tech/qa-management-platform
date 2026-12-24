<div class="space-y-6">
    @if ($isManager && $managerMetrics !== null)
        {{-- Filters & Exports --}}
        <x-ui.card>
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">QA Analytics &amp; Reports</h3>
                <p class="text-xs text-slate-500">Live SQL-aggregated metrics scoped strictly to your authorized projects (UTC stored, IST displayed).</p>
            </x-slot:header>
            <x-slot:actions>
                @if ($canExport)
                    @foreach (['tickets' => 'Tickets CSV', 'executions' => 'Executions CSV', 'workload' => 'Workload CSV', 'releases' => 'Releases CSV'] as $key => $label)
                        <x-ui.button variant="secondary" size="xs" :href="route('analytics.export', ['report' => $key, 'project' => $exportProjectParam])">
                            {{ $label }}
                        </x-ui.button>
                    @endforeach
                @endif
            </x-slot:actions>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.select label="Project" wire:model.live="projectFilter">
                    <option value="">All authorized projects</option>
                    @foreach ($managerProjects as $p)
                        <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.input label="From date (IST)" type="date" wire:model.live="dateFrom" />
                <x-ui.input label="To date (IST)" type="date" wire:model.live="dateTo" />

                <x-ui.select label="Tester" wire:model.live="testerFilter">
                    <option value="">All testers</option>
                    @foreach ($testers as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </x-ui.select>

                @if ($selectedProject)
                    <x-ui.select label="Severity" wire:model.live="severityFilter">
                        <option value="">All severities</option>
                        @foreach ($severities as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select label="Priority" wire:model.live="priorityFilter">
                        <option value="">All priorities</option>
                        @foreach ($priorities as $pr)
                            <option value="{{ $pr->id }}">{{ $pr->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select label="Release" wire:model.live="releaseFilter">
                        <option value="">All releases</option>
                        @foreach ($releases as $rel)
                            <option value="{{ $rel->id }}">{{ $rel->version }} — {{ $rel->name }}</option>
                        @endforeach
                    </x-ui.select>
                @endif

                <div class="flex items-end">
                    <x-ui.button variant="ghost" size="sm" wire:click="resetFilters">Reset filters</x-ui.button>
                </div>
            </div>
        </x-ui.card>

        {{-- Summary KPIs --}}
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-ui.stat label="Total tickets" :value="$managerMetrics['tickets']['total']" :meta="$managerMetrics['tickets']['open'].' open · '.$managerMetrics['tickets']['closed'].' closed'" />
            <x-ui.stat label="Pending approvals" :value="$managerMetrics['tickets']['pendingReview']" :meta="$managerMetrics['tickets']['rejectedOrClarify'].' rejected/clarify'" />
            <x-ui.stat label="Test cases" :value="$managerMetrics['testing']['totalCases']" :meta="$managerMetrics['testing']['assignedCases'].' assigned · '.$managerMetrics['testing']['unassignedCases'].' unassigned'" />
            <x-ui.stat label="Execution pass rate" :value="$managerMetrics['quality']['passRate'].'%'" :meta="$managerMetrics['testing']['totalRuns'].' total runs'" />
            <x-ui.stat label="Retests requested" :value="$managerMetrics['testing']['retestRequests']" :meta="$managerMetrics['testing']['pendingExecutions'].' runs in review'" />
        </dl>

        {{-- Pure-CSS Bar Charts --}}
        <div class="grid gap-6 lg:grid-cols-3">
            <x-ui.card>
                <x-slot:header><h3 class="text-sm font-semibold text-slate-900">Tickets by Status</h3></x-slot:header>
                @php($maxStatus = max(1, collect($managerMetrics['tickets']['byStatus'])->max('count') ?? 1))
                <div class="space-y-2.5 text-xs">
                    @forelse ($managerMetrics['tickets']['byStatus'] as $row)
                        <div>
                            <div class="mb-1 flex justify-between"><span class="text-slate-700">{{ $row['label'] }}</span><span class="font-semibold tabular-nums">{{ $row['count'] }}</span></div>
                            <div class="h-2.5 overflow-hidden rounded-[3px] border border-[#1a1a1a] bg-[#f5f5f5]"><div class="h-full bg-[#1a1a1a]" style="width: {{ round(($row['count'] / $maxStatus) * 100) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-slate-400">No ticket data for selected filters.</p>
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card>
                <x-slot:header><h3 class="text-sm font-semibold text-slate-900">Tickets by Severity</h3></x-slot:header>
                @php($maxSev = max(1, collect($managerMetrics['tickets']['bySeverity'])->max('count') ?? 1))
                <div class="space-y-2.5 text-xs">
                    @forelse ($managerMetrics['tickets']['bySeverity'] as $row)
                        <div>
                            <div class="mb-1 flex justify-between"><span class="text-slate-700">{{ $row['label'] }}</span><span class="font-semibold tabular-nums">{{ $row['count'] }}</span></div>
                            <div class="h-2.5 overflow-hidden rounded-[3px] border border-[#1a1a1a] bg-[#f5f5f5]"><div class="h-full bg-[#242424]" style="width: {{ round(($row['count'] / $maxSev) * 100) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-slate-400">No severity data for selected filters.</p>
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card>
                <x-slot:header><h3 class="text-sm font-semibold text-slate-900">Execution Outcomes</h3></x-slot:header>
                <div class="space-y-2.5 text-xs">
                    @foreach ([
                        ['label' => 'Pass', 'count' => $managerMetrics['testing']['passed'], 'pct' => $managerMetrics['quality']['passRate'], 'cls' => 'bg-emerald-500'],
                        ['label' => 'Fail', 'count' => $managerMetrics['testing']['failed'], 'pct' => $managerMetrics['quality']['failRate'], 'cls' => 'bg-red-500'],
                        ['label' => 'Blocked', 'count' => $managerMetrics['testing']['blocked'], 'pct' => $managerMetrics['quality']['blockedRate'], 'cls' => 'bg-amber-500'],
                    ] as $bar)
                        <div>
                            <div class="mb-1 flex justify-between"><span class="text-slate-700">{{ $bar['label'] }}</span><span class="font-semibold tabular-nums">{{ $bar['count'] }} ({{ $bar['pct'] }}%)</span></div>
                            <div class="h-2.5 overflow-hidden rounded-[3px] border border-[#1a1a1a] bg-[#f5f5f5]"><div class="h-full {{ $bar['cls'] }}" style="width: {{ $bar['pct'] }}%"></div></div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>

        {{-- Many-to-one Tester Workload --}}
        <x-ui.card :padded="false">
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">QA Tester Workload</h3>
                <p class="text-xs text-slate-500">Aggregated across authorized projects (many-to-one test cases per tester).</p>
            </x-slot:header>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5">QA Tester</th>
                            <th class="px-5 py-2.5">Assigned Cases</th>
                            <th class="px-5 py-2.5">Pending</th>
                            <th class="px-5 py-2.5">In Review</th>
                            <th class="px-5 py-2.5">Accepted</th>
                            <th class="px-5 py-2.5">Retests Requested</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-white">
                        @forelse ($managerMetrics['workload'] as $w)
                            <tr>
                                <td class="px-5 py-2.5 font-medium text-slate-900">{{ $w['name'] }} <span class="font-normal text-slate-400">({{ $w['email'] }})</span></td>
                                <td class="px-5 py-2.5 font-semibold tabular-nums">{{ $w['assigned'] }}</td>
                                <td class="px-5 py-2.5 tabular-nums">{{ $w['pending'] }}</td>
                                <td class="px-5 py-2.5 tabular-nums">{{ $w['in_review'] }}</td>
                                <td class="px-5 py-2.5 tabular-nums text-emerald-700">{{ $w['accepted'] }}</td>
                                <td class="px-5 py-2.5 tabular-nums text-amber-700">{{ $w['retests'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-6 text-center text-slate-400">No assigned test cases yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        {{-- Upcoming Releases & Trend --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card :padded="false">
                <x-slot:header><h3 class="text-sm font-semibold text-slate-900">Upcoming Releases</h3></x-slot:header>
                <div class="divide-y divide-line text-xs">
                    @forelse ($managerMetrics['releases']['upcoming'] as $rel)
                        <div class="flex items-center justify-between gap-2 px-5 py-3">
                            <div>
                                <a href="{{ route('projects.releases.show', [$rel->project_id, $rel->id]) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                    <span class="font-mono text-brand-600">{{ $rel->project?->code }} {{ $rel->version }}</span> — {{ $rel->name }}
                                </a>
                                <div class="text-[11px] text-slate-400">Planned: {{ $rel->planned_release_date?->format('d M Y') ?? 'TBD' }}</div>
                            </div>
                            <span class="tabular-nums text-slate-600">{{ $rel->unresolved_tickets_count }} unresolved / {{ $rel->tickets_count }} total</span>
                        </div>
                    @empty
                        <div class="px-5 py-6 text-center text-slate-400">No active upcoming releases.</div>
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card :padded="false">
                <x-slot:header><h3 class="text-sm font-semibold text-slate-900">14-Day Execution Trend (UTC)</h3></x-slot:header>
                <div class="divide-y divide-line text-xs">
                    @forelse ($managerMetrics['quality']['trend'] as $day)
                        <div class="flex items-center justify-between px-5 py-2.5 tabular-nums">
                            <span class="font-mono text-slate-600">{{ $day['day'] }}</span>
                            <span>Total: <strong>{{ $day['total'] }}</strong></span>
                            <span class="text-emerald-700">Pass: {{ $day['passed'] }}</span>
                            <span class="text-red-600">Fail: {{ $day['failed'] }}</span>
                        </div>
                    @empty
                        <div class="px-5 py-6 text-center text-slate-400">No executions recorded in the last 14 days.</div>
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    @endif

    @if (! $isManager && $testerMetrics !== null)
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.stat label="Assigned tickets" :value="$testerMetrics['assignedTickets']" />
            <x-ui.stat label="Assigned test cases" :value="$testerMetrics['assignedCases']" :meta="$testerMetrics['pendingExecutions'].' pending'" />
            <x-ui.stat label="Completed runs" :value="$testerMetrics['completedExecutions']" :meta="$testerMetrics['passed'].' pass · '.$testerMetrics['failed'].' fail'" />
            <x-ui.stat label="Retests requested" :value="$testerMetrics['retestRequests']" :meta="$testerMetrics['blocked'].' blocked'" />
        </dl>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card :padded="false">
                <x-slot:header><h3 class="text-sm font-semibold text-slate-900">My Recent Executions</h3></x-slot:header>
                <div class="divide-y divide-line text-xs">
                    @forelse ($testerMetrics['recentRuns'] as $run)
                        <div class="flex items-center justify-between gap-2 px-5 py-3">
                            <div>
                                <a href="{{ route('projects.test-cases.show', [$run->project_id, $run->test_case_id]) }}" class="font-mono font-medium text-brand-600 hover:underline">
                                    {{ $run->testCase?->code }} #{{ $run->execution_no }}
                                </a>
                                <div class="text-[11px] text-slate-400">{{ $run->executed_at?->setTimezone($run->project?->timezone ?? 'Asia/Kolkata')->format('d M Y, H:i') }}</div>
                            </div>
                            <x-ui.badge :variant="$run->result->badgeVariant()" dot>{{ $run->result->label() }}</x-ui.badge>
                        </div>
                    @empty
                        <div class="px-5 py-6 text-center text-slate-400">No executions submitted yet.</div>
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card :padded="false">
                <x-slot:header><h3 class="text-sm font-semibold text-slate-900">Upcoming Releases</h3></x-slot:header>
                <div class="divide-y divide-line text-xs">
                    @forelse ($testerMetrics['upcomingReleases'] as $rel)
                        <div class="flex items-center justify-between px-5 py-3">
                            <a href="{{ route('projects.releases.show', [$rel->project_id, $rel->id]) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                <span class="font-mono text-brand-600">{{ $rel->project?->code }} {{ $rel->version }}</span> — {{ $rel->name }}
                            </a>
                            <x-ui.badge :variant="$rel->status->badgeVariant()">{{ $rel->status->label() }}</x-ui.badge>
                        </div>
                    @empty
                        <div class="px-5 py-6 text-center text-slate-400">No upcoming releases.</div>
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    @endif
</div>
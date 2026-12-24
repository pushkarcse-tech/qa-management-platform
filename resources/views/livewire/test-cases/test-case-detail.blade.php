<div class="space-y-6">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    <x-ui.page-header :title="$testCase->code.' — '.$testCase->title" :description="'Ticket: '.$testCase->ticket?->code.' · '.$testCase->ticket?->title">
        <x-slot:actions>
            <x-ui.badge :variant="$testCase->status->badgeVariant()" dot>{{ $testCase->status->label() }}</x-ui.badge>
            @can('update', $testCase)
                <x-ui.button variant="secondary" size="sm" :href="route('projects.test-cases.edit', [$project, $testCase])">Edit</x-ui.button>
            @endcan
            <x-ui.button variant="secondary" size="sm" :href="route('projects.tickets.show', [$project, $testCase->ticket_id])">View ticket</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card>
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">Specification</h3>
                </x-slot:header>
                <div class="space-y-4 text-sm text-slate-700">
                    @if ($testCase->description)
                        <div>
                            <div class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Description</div>
                            <div class="whitespace-pre-line">{{ $testCase->description }}</div>
                        </div>
                    @endif
                    @if ($testCase->preconditions)
                        <div>
                            <div class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Preconditions</div>
                            <div class="whitespace-pre-line">{{ $testCase->preconditions }}</div>
                        </div>
                    @endif
                    <div>
                        <div class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Test Steps</div>
                        <div class="whitespace-pre-line rounded-md border border-line bg-slate-50/70 p-3">{{ $testCase->test_steps }}</div>
                    </div>
                    <div>
                        <div class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Expected Result</div>
                        <div class="whitespace-pre-line rounded-md border border-emerald-200 bg-emerald-50/40 p-3 text-slate-800">{{ $testCase->expected_result }}</div>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card :padded="false">
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">Test Case History</h3>
                </x-slot:header>
                <div class="divide-y divide-line">
                    @foreach ($testCase->history as $entry)
                        <div class="flex flex-col gap-1 px-5 py-3 text-xs sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="font-medium text-slate-900">{{ ucwords(str_replace('_', ' ', $entry->event_type)) }}</div>
                                @if ($entry->comment)
                                    <div class="text-slate-600">{{ $entry->comment }}</div>
                                @endif
                                <div class="text-slate-400">by {{ $entry->actor?->name ?? 'System' }}</div>
                            </div>
                            <span class="whitespace-nowrap tabular-nums text-slate-500">
                                {{ $entry->created_at?->setTimezone($project->timezone)->format('d M Y, H:i') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">Details</h3>
                </x-slot:header>
                <dl class="space-y-3 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Code</dt>
                        <dd class="font-mono font-medium text-slate-900">{{ $testCase->code }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Priority</dt>
                        <dd class="font-medium text-slate-900">{{ $testCase->priority?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Assigned Tester</dt>
                        <dd class="font-medium text-slate-900">{{ $testCase->assignedTester?->name ?? 'Unassigned' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Created by</dt>
                        <dd class="font-medium text-slate-900">{{ $testCase->creator?->name ?? '—' }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            @can('assign', $testCase)
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Assign QA Tester</h3>
                        <p class="text-xs text-slate-500">Active QA members in {{ $project->code }} only.</p>
                    </x-slot:header>
                    <form wire:submit="assignTester" class="space-y-3">
                        <x-ui.select label="QA Tester" wire:model="assignTesterId">
                            <option value="">Select tester...</option>
                            @foreach ($testers as $tester)
                                <option value="{{ $tester->id }}">{{ $tester->name }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input label="Note (optional)" wire:model="assignReason" placeholder="Assignment note..." />
                        <x-ui.button type="submit" variant="secondary" size="sm" class="w-full">Save assignment</x-ui.button>
                    </form>
                </x-ui.card>
            @endcan
        </div>
    </div>
</div>

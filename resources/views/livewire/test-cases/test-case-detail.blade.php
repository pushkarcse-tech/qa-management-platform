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

            @can('create', [\App\Models\TestExecution::class, $testCase])
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Submit Test Execution</h3>
                        <p class="text-xs text-slate-500">Every submission creates a new historical record; prior runs are never overwritten.</p>
                    </x-slot:header>

                    <form wire:submit="submitExecution" class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-3">
                            <x-ui.select label="Result" wire:model="executionResult">
                                <option value="pass">Pass</option>
                                <option value="fail">Fail</option>
                                <option value="blocked">Blocked</option>
                            </x-ui.select>
                        </div>

                        <x-ui.rich-text
                            label="Observations (mandatory for Fail or Blocked)"
                            model="executionObservations"
                            :initial="$executionObservations"
                            placeholder="Record observed behavior, steps performed, or blocker details..."
                            min-height="95px"
                        />

                        <div>
                            <x-ui.button type="submit" size="sm" wire:loading.attr="disabled">Submit execution</x-ui.button>
                        </div>
                        <p class="text-[11px] text-slate-400">After submitting, attach screenshots, recordings, or logs directly to that execution record below.</p>
                    </form>
                </x-ui.card>
            @endcan

            <x-ui.card :padded="false">
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">Execution History</h3>
                    <p class="text-xs text-slate-500 tabular-nums">{{ $testCase->executions->count() }} {{ \Illuminate\Support\Str::plural('run', $testCase->executions->count()) }}</p>
                </x-slot:header>

                <div class="divide-y divide-line">
                    @forelse ($testCase->executions as $execution)
                        <div class="space-y-2.5 px-5 py-4 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-semibold text-slate-900">#{{ $execution->execution_no }}</span>
                                    <x-ui.badge :variant="$execution->result->badgeVariant()" dot>{{ $execution->result->label() }}</x-ui.badge>
                                    <x-ui.badge :variant="$execution->review_status->badgeVariant()">{{ $execution->review_status->label() }}</x-ui.badge>
                                </div>
                                <span class="tabular-nums text-slate-500">
                                    {{ $execution->executor?->name ?? 'Tester' }} &middot; {{ $execution->executed_at?->setTimezone($project->timezone)->format('d M Y, H:i') }}
                                </span>
                            </div>

                            @if ($execution->observations)
                                <div class="qa-prose text-slate-700">{!! app(\App\Services\Content\RichTextSanitizer::class)->renderHtml($execution->observations) !!}</div>
                            @endif

                            @if (app(\App\Policies\AttachmentPolicy::class)->canViewOwner(auth()->user(), $project, \App\Models\Attachment::TYPE_TEST_EXECUTION, $execution))
                                <livewire:attachments.attachment-manager
                                    :project="$project"
                                    :attachable-type="\App\Models\Attachment::TYPE_TEST_EXECUTION"
                                    :attachable-id="$execution->id"
                                    :heading="'Execution #'.$execution->execution_no.' Evidence'"
                                    :compact="true"
                                    :key="'exec-attachments-'.$execution->id"
                                />
                            @endif

                            @if ($execution->reviewer)
                                <div class="rounded border border-line bg-slate-50 px-3 py-2 text-slate-600">
                                    Reviewed by <span class="font-medium text-slate-800">{{ $execution->reviewer->name }}</span>
                                    ({{ $execution->reviewed_at?->setTimezone($project->timezone)->format('d M Y, H:i') }}):
                                    {{ $execution->review_comment ?: 'No comment' }}
                                </div>
                            @endif

                            @can('review', $execution)
                                <div class="space-y-2 rounded-md border border-brand-200 bg-brand-50/40 p-3">
                                    <x-ui.input label="Review comment (mandatory for retest)" wire:model="reviewComment" placeholder="Feedback for the tester..." />
                                    <div class="flex gap-2">
                                        <x-ui.button size="xs" wire:click="reviewExecution({{ $execution->id }}, true)">Accept result</x-ui.button>
                                        <x-ui.button variant="danger-outline" size="xs" wire:click="reviewExecution({{ $execution->id }}, false)">Request retest</x-ui.button>
                                    </div>
                                </div>
                            @endcan
                        </div>
                    @empty
                        <div class="px-5 py-6 text-center text-xs text-slate-500">
                            No executions submitted yet.
                        </div>
                    @endforelse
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
                            <option value="">Unassigned</option>
                            @foreach ($testers as $tester)
                                <option value="{{ $tester->id }}">{{ $tester->name }} ({{ $tester->email }})</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input label="Note (optional)" wire:model="assignReason" placeholder="Assignment note..." />
                        <div class="flex gap-2">
                            <x-ui.button type="submit" variant="secondary" size="sm" class="flex-1">Save assignment</x-ui.button>
                            @if ($testCase->assignedTester)
                                <x-ui.button type="button" variant="danger-outline" size="sm" wire:click="unassignTester">Unassign</x-ui.button>
                            @endif
                        </div>
                    </form>
                </x-ui.card>
            @endcan
        </div>
    </div>
</div>

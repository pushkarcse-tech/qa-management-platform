<div class="space-y-6">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    <x-ui.page-header :title="$ticket->code.' — '.$ticket->title">
        <x-slot:actions>
            <x-ui.badge :variant="$ticket->review_status->badgeVariant()">{{ $ticket->review_status->label() }}</x-ui.badge>
            <x-ui.badge :variant="$ticket->status->badgeVariant()" dot>{{ $ticket->status->label() }}</x-ui.badge>
            @can('update', $ticket)
                <x-ui.button variant="secondary" size="sm" :href="route('projects.tickets.edit', [$project, $ticket])">Edit</x-ui.button>
            @endcan
            @can('pick', $ticket)
                <x-ui.button size="sm" wire:click="pick" wire:loading.attr="disabled">Pick ticket</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Main content --}}
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card>
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">Description</h3>
                </x-slot:header>
                <div class="qa-prose text-sm leading-relaxed text-slate-700">{!! app(\App\Services\Content\RichTextSanitizer::class)->renderHtml($ticket->description) !!}</div>
                @if (! $ticket->status->allowsCoreFieldEdits())
                    <x-slot:footer>
                        <p class="text-xs text-slate-500">Core reproduction fields are locked in <strong>{{ $ticket->status->label() }}</strong> state (D-07).</p>
                    </x-slot:footer>
                @endif
            </x-ui.card>

            @if ($ticket->resolution_note)
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Resolution Note</h3>
                    </x-slot:header>
                    <div class="whitespace-pre-line text-sm text-slate-700">{{ $ticket->resolution_note }}</div>
                    @if ($ticket->fix_build_version)
                        <p class="mt-2 text-xs text-slate-500">Fix build: <span class="font-mono font-medium text-slate-800">{{ $ticket->fix_build_version }}</span></p>
                    @endif
                </x-ui.card>
            @endif

            @can('reviewTicket', $ticket)
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Ticket Review</h3>
                        <p class="text-xs text-slate-500">Approve for testing, request clarification, or reject (distinct from Invalid). Comment mandatory for Reject / Clarify.</p>
                    </x-slot:header>
                    <div class="space-y-3">
                        <x-ui.textarea label="Review comment" wire:model="reviewComment" rows="2" placeholder="Optional for Approve, mandatory for Clarify or Reject..." />
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button size="sm" wire:click="reviewTicketDecision('approved')">Approve ticket</x-ui.button>
                            <x-ui.button variant="secondary" size="sm" wire:click="reviewTicketDecision('sent_back')">Send back for clarification</x-ui.button>
                            <x-ui.button variant="danger-outline" size="sm" wire:click="reviewTicketDecision('rejected')">Reject ticket</x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            @endcan

            @can('resubmitForReview', $ticket)
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Clarification Requested</h3>
                        <p class="text-xs text-slate-500">Update the ticket or add clarification notes, then resubmit for QA Manager review.</p>
                    </x-slot:header>
                    <div class="space-y-3">
                        <x-ui.textarea label="Clarification note" wire:model="reviewComment" rows="2" placeholder="Summarize what you clarified..." />
                        <x-ui.button size="sm" wire:click="resubmitForReview">Resubmit for review</x-ui.button>
                    </div>
                </x-ui.card>
            @endcan

            {{-- Authorized workflow actions --}}
            @php
                $canValidate = auth()->user()?->can('markValid', $ticket) || auth()->user()?->can('markInvalid', $ticket);
                $canDecideInvalid = auth()->user()?->can('acceptInvalid', $ticket) || auth()->user()?->can('sendBackInvalid', $ticket);
                $canResolve = auth()->user()?->can('resolve', $ticket);
                $canResume = auth()->user()?->can('resume', $ticket);
                $canReverify = auth()->user()?->can('reverify', $ticket);
                $canReopenClosed = auth()->user()?->can('reopenClosed', $ticket);
                $canCloseCompleted = auth()->user()?->can('closeCompleted', $ticket);
            @endphp

            @if ($canValidate || $canDecideInvalid || $canResolve || $canResume || $canReverify || $canReopenClosed || $canCloseCompleted)
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Workflow Actions</h3>
                        <p class="text-xs text-slate-500">Available actions are determined by your project permissions and the current ticket state.</p>
                    </x-slot:header>

                    <div class="space-y-4">
                        @if ($canResolve)
                            <div class="space-y-3">
                                <x-ui.textarea label="Resolution note (required)" wire:model="resolutionNote" rows="3" placeholder="Explain the fix and verification notes..." />
                                <x-ui.input label="Fix build / version (optional)" wire:model="fixBuildVersion" placeholder="e.g. v1.5.0" />
                                <x-ui.button size="sm" wire:click="resolveTicket" wire:loading.attr="disabled">Mark resolved</x-ui.button>
                            </div>
                        @else
                            <x-ui.textarea
                                label="Comment / reason (required for Invalid, Send Back, Fail Reverification, and Reopen Closed)"
                                wire:model="actionComment"
                                rows="2"
                                placeholder="Add context for this transition..."
                            />
                            <div class="flex flex-wrap gap-2">
                                @can('markValid', $ticket)
                                    <x-ui.button size="sm" wire:click="markValid" wire:loading.attr="disabled">Mark valid (In Progress)</x-ui.button>
                                @endcan
                                @can('markInvalid', $ticket)
                                    <x-ui.button variant="danger-outline" size="sm" wire:click="markInvalid" wire:loading.attr="disabled">Mark invalid</x-ui.button>
                                @endcan
                                @can('acceptInvalid', $ticket)
                                    <x-ui.button variant="danger" size="sm" wire:click="acceptInvalid" wire:loading.attr="disabled">Accept invalid (Close)</x-ui.button>
                                @endcan
                                @can('sendBackInvalid', $ticket)
                                    <x-ui.button variant="secondary" size="sm" wire:click="sendBackInvalid" wire:loading.attr="disabled">Send back to developer</x-ui.button>
                                @endcan
                                @can('resume', $ticket)
                                    <x-ui.button size="sm" wire:click="resume" wire:loading.attr="disabled">Resume (In Progress)</x-ui.button>
                                @endcan
                                @can('reverify', $ticket)
                                    <x-ui.button size="sm" wire:click="reverifyPass" wire:loading.attr="disabled">Pass reverification (Close)</x-ui.button>
                                    <x-ui.button variant="danger" size="sm" wire:click="reverifyFail" wire:loading.attr="disabled">Fail reverification (Reopen)</x-ui.button>
                                @endcan
                                @can('reopenClosed', $ticket)
                                    <x-ui.button variant="secondary" size="sm" wire:click="reopenClosed" wire:loading.attr="disabled">Reopen closed ticket</x-ui.button>
                                @endcan
                                @can('closeCompleted', $ticket)
                                    <x-ui.button
                                        size="sm"
                                        wire:click="closeCompleted"
                                        wire:loading.attr="disabled"
                                        :disabled="! $testingStats['allAccepted']"
                                        title="Requires at least one accepted test case and zero unaccepted cases"
                                    >
                                        Approve &amp; Close Ticket ({{ $testingStats['accepted'] }}/{{ $testingStats['total'] }})
                                    </x-ui.button>
                                @endcan
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @endif

            {{-- Test Cases & Testing Progress --}}
            <x-ui.card :padded="false">
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">Test Cases &amp; Testing Progress</h3>
                    <p class="text-xs text-slate-500 tabular-nums">
                        {{ $testingStats['accepted'] }} / {{ $testingStats['total'] }} accepted
                        @if ($testingStats['pendingReview'] > 0) · {{ $testingStats['pendingReview'] }} pending review @endif
                        @if ($testingStats['failed'] > 0) · {{ $testingStats['failed'] }} failed @endif
                        @if ($testingStats['blocked'] > 0) · {{ $testingStats['blocked'] }} blocked @endif
                    </p>
                </x-slot:header>
                <x-slot:actions>
                    @can('create', [\App\Models\TestCase::class, $project, $ticket])
                        <x-ui.button size="xs" :href="route('projects.tickets.test-cases.create', [$project, $ticket])">New test case</x-ui.button>
                    @elsecan('create', [\App\Models\TestCase::class, $project])
                        <span class="text-xs text-amber-700" title="Approve this ticket before adding test cases.">
                            Requires ticket approval ({{ $ticket->review_status->label() }})
                        </span>
                    @endcan
                </x-slot:actions>

                @if ($ticket->review_status !== \App\Enums\TicketReviewStatus::APPROVED && auth()->user()?->can('create', [\App\Models\TestCase::class, $project]))
                    <div class="border-b border-line bg-amber-50/70 px-5 py-2.5 text-xs text-amber-800">
                        Test cases can only be created after this ticket is approved by a QA Manager. Current review status: <strong>{{ $ticket->review_status->label() }}</strong>.
                    </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-2.5">Test Case</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5">Assigned Tester</th>
                                <th class="px-5 py-2.5">Latest Execution</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line bg-white">
                            @forelse ($testCases as $case)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-5 py-3">
                                        @can('view', $case)
                                            <a href="{{ route('projects.test-cases.show', [$project, $case]) }}" class="group block">
                                                <span class="font-mono font-medium text-brand-600 group-hover:underline">{{ $case->code }}</span>
                                                <span class="block text-sm font-medium text-slate-900">{{ $case->title }}</span>
                                            </a>
                                        @else
                                            <span class="font-mono font-medium text-slate-500">{{ $case->code }}</span>
                                            <span class="block text-sm text-slate-700">{{ $case->title }}</span>
                                        @endcan
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <x-ui.badge :variant="$case->status->badgeVariant()" dot>{{ $case->status->label() }}</x-ui.badge>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-700">
                                        {{ $case->assignedTester?->name ?? 'Unassigned' }}
                                    </td>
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
                                    <td colspan="4" class="px-5 py-6 text-center text-xs text-slate-500">
                                        No test cases created for this ticket yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>

            {{-- Ticket Evidence / Attachments (D-16b) --}}
            @if (app(\App\Services\Authorization\PermissionScopeService::class)->hasActiveProjectPermission(auth()->user(), $project, \App\Enums\PermissionKey::TICKET_ATTACHMENT_DOWNLOAD))
                <livewire:attachments.attachment-manager
                    :project="$project"
                    :attachable-type="\App\Models\Attachment::TYPE_TICKET"
                    :attachable-id="$ticket->id"
                    heading="Ticket Evidence &amp; Attachments"
                    :key="'ticket-attachments-'.$ticket->id"
                />
            @endif

            {{-- Comments --}}
            <x-ui.card>
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">Comments</h3>
                    <p class="text-xs text-slate-500 tabular-nums">{{ $ticket->comments->count() }} {{ \Illuminate\Support\Str::plural('comment', $ticket->comments->count()) }}</p>
                </x-slot:header>

                <div class="space-y-4">
                    @forelse ($ticket->comments as $comment)
                        <div class="rounded-md border border-line bg-slate-50/50 p-3.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-900">{{ $comment->author?->name ?? 'User' }}</span>
                                <span class="tabular-nums text-slate-500">{{ $comment->created_at?->setTimezone($project->timezone)->format('d M Y, H:i') }}</span>
                            </div>
                            <div class="qa-prose mt-1.5 text-sm text-slate-700">{!! app(\App\Services\Content\RichTextSanitizer::class)->renderHtml($comment->body) !!}</div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No comments yet.</p>
                    @endforelse

                    @can('comment', $ticket)
                        <form wire:submit="postComment" class="space-y-2 border-t border-line pt-4">
                            <x-ui.rich-text
                                label="Add a comment"
                                model="commentBody"
                                :initial="$commentBody"
                                placeholder="Write an update..."
                                min-height="80px"
                                :error="$errors->first('commentBody')"
                            />
                            <x-ui.button type="submit" variant="secondary" size="sm" wire:loading.attr="disabled">Post comment</x-ui.button>
                        </form>
                    @endcan
                </div>
            </x-ui.card>

            @if ($ticket->approvals->isNotEmpty())
                <x-ui.card :padded="false">
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Approval History</h3>
                        <p class="text-xs text-slate-500">Append-only ticket review and final completion decisions.</p>
                    </x-slot:header>
                    <div class="divide-y divide-line text-xs">
                        @foreach ($ticket->approvals as $approval)
                            <div class="flex flex-col gap-1 px-5 py-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-2 font-medium text-slate-900">
                                        <span>{{ $approval->decision_type === \App\Models\TicketApproval::TYPE_FINAL_COMPLETION ? 'Final Completion' : 'Ticket Review' }}</span>
                                        <x-ui.badge :variant="$approval->decision === 'approved' ? 'success' : ($approval->decision === 'rejected' ? 'danger' : 'info')">
                                            {{ ucwords(str_replace('_', ' ', $approval->decision)) }}
                                        </x-ui.badge>
                                    </div>
                                    @if ($approval->comment)
                                        <div class="text-slate-600">{{ $approval->comment }}</div>
                                    @endif
                                    <div class="text-slate-400">by {{ $approval->actor?->name ?? 'User' }}</div>
                                </div>
                                <span class="whitespace-nowrap tabular-nums text-slate-500">
                                    {{ $approval->decided_at?->setTimezone($project->timezone)->format('d M Y, H:i') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            {{-- Immutable Status History --}}
            <x-ui.card :padded="false">
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">Status History</h3>
                    <p class="text-xs text-slate-500">Immutable record of transitions and ownership updates.</p>
                </x-slot:header>
                <div class="divide-y divide-line">
                    @foreach ($ticket->statusHistory as $event)
                        <div class="flex flex-col gap-1 px-5 py-3 text-xs sm:flex-row sm:items-start sm:justify-between">
                            <div class="space-y-0.5">
                                <div class="font-medium text-slate-900">
                                    {{ $event->from_status ? str_replace('_', ' ', ucfirst($event->from_status)).' → ' : '' }}{{ str_replace('_', ' ', ucfirst($event->to_status)) }}
                                </div>
                                @if ($event->comment)
                                    <div class="text-slate-600">{{ $event->comment }}</div>
                                @endif
                                <div class="text-slate-400">by {{ $event->actor?->name ?? 'System' }}</div>
                            </div>
                            <span class="whitespace-nowrap tabular-nums text-slate-500">
                                {{ $event->created_at?->setTimezone($project->timezone)->format('d M Y, H:i') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>

        {{-- Sidebar metadata --}}
        <div class="space-y-6">
            <x-ui.card>
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">Details</h3>
                </x-slot:header>
                <dl class="space-y-3 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Project</dt>
                        <dd class="font-mono font-medium text-slate-900">{{ $project->code }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Severity</dt>
                        <dd class="font-medium text-slate-900">{{ $ticket->severity?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Priority</dt>
                        <dd class="font-medium text-slate-900">{{ $ticket->priority?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Module</dt>
                        <dd class="font-medium text-slate-900">{{ $ticket->module?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Environment</dt>
                        <dd class="font-medium text-slate-900">{{ $ticket->environment?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Build</dt>
                        <dd class="font-mono font-medium text-slate-900">{{ $ticket->build_version ?? '—' }}</dd>
                    </div>
                    <div class="border-t border-line pt-3 flex justify-between gap-2">
                        <dt class="text-slate-500">Assigned QA Tester</dt>
                        <dd class="font-medium text-slate-900">{{ $ticket->assignee?->name ?? 'Unassigned' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">QA reverifier</dt>
                        <dd class="font-medium text-slate-900">{{ $ticket->reverifier?->name ?? $ticket->raiser?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Raised by</dt>
                        <dd class="font-medium text-slate-900">{{ $ticket->raiser?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Reopen count</dt>
                        <dd class="tabular-nums font-medium text-slate-900">{{ $ticket->reopen_count }}</dd>
                    </div>
                </dl>
                @if (app(\App\Services\Chat\ProjectChatService::class)->activeMembership(auth()->user(), $project) !== null)
                    <div class="mt-4 border-t border-line pt-3">
                        <x-ui.button variant="secondary" size="sm" class="w-full" :href="route('projects.chat', $project)">
                            Open project chat
                        </x-ui.button>
                    </div>
                @endif
            </x-ui.card>

            @can('assign', $ticket)
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">{{ $ticket->assignee ? 'Reassign QA Tester' : 'Assign QA Tester' }}</h3>
                        <p class="text-xs text-slate-500">Independent of individual test-case assignments.</p>
                    </x-slot:header>
                    <form wire:submit="reassign" class="space-y-3">
                        <x-ui.select label="QA Tester" wire:model="assigneeId">
                            <option value="">Unassigned</option>
                            @foreach ($eligibleTesters as $tester)
                                <option value="{{ $tester->id }}">{{ $tester->name }} ({{ $tester->email }})</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input label="Reason (optional)" wire:model="assignReason" placeholder="Assignment note..." />
                        <div class="flex gap-2">
                            <x-ui.button type="submit" variant="secondary" size="sm" class="flex-1">Save tester</x-ui.button>
                            @if ($ticket->assignee)
                                <x-ui.button type="button" variant="danger-outline" size="sm" wire:click="unassignTester">Unassign</x-ui.button>
                            @endif
                        </div>
                    </form>
                </x-ui.card>
            @endcan

            @if ($ticket->assignments->isNotEmpty())
                <x-ui.card :padded="false">
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Assignment History</h3>
                    </x-slot:header>
                    <div class="divide-y divide-line text-xs">
                        @foreach ($ticket->assignments as $assignment)
                            <div class="px-5 py-2.5 space-y-0.5">
                                <div class="font-medium text-slate-900">
                                    {{ $assignment->toUser?->name ?? 'Unassigned' }}
                                    @if ($assignment->ended_at === null)
                                        <x-ui.badge variant="success" class="ml-1">Current</x-ui.badge>
                                    @endif
                                </div>
                                @if ($assignment->reason)
                                    <div class="text-slate-600">{{ $assignment->reason }}</div>
                                @endif
                                <div class="tabular-nums text-slate-400">
                                    by {{ $assignment->assigner?->name ?? 'System' }} · {{ $assignment->assigned_at?->setTimezone($project->timezone)->format('d M Y, H:i') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            @can('reassignReverification', $ticket)
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Reassign Reverification (D-10)</h3>
                        <p class="text-xs text-slate-500">QA Manager only; mandatory reason recorded.</p>
                    </x-slot:header>
                    <form wire:submit="reassignReverification" class="space-y-3">
                        <x-ui.select label="QA Tester" wire:model="reverifyTesterId">
                            <option value="">Select QA member...</option>
                            @foreach ($qaReverifiers as $tester)
                                <option value="{{ $tester->id }}">{{ $tester->name }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input label="Reason (mandatory)" wire:model="reverifyReason" placeholder="e.g. Original tester on leave" required />
                        <x-ui.button type="submit" variant="secondary" size="sm" class="w-full">Reassign reverification</x-ui.button>
                    </form>
                </x-ui.card>
            @endcan

            @if ($ticket->reverifications->isNotEmpty())
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Reverification History</h3>
                    </x-slot:header>
                    <div class="space-y-3 text-xs">
                        @foreach ($ticket->reverifications as $rev)
                            <div class="rounded border border-line bg-slate-50/50 p-2.5 space-y-0.5">
                                <div class="font-medium text-slate-900">
                                    {{ $rev->assignedTester?->name ?? 'Tester' }}
                                    @if ($rev->result)
                                        <x-ui.badge :variant="$rev->result === 'pass' ? 'success' : 'danger'" class="ml-1">{{ ucfirst($rev->result) }}</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="warning" class="ml-1">Pending</x-ui.badge>
                                    @endif
                                </div>
                                @if ($rev->reassignment_reason)
                                    <div class="text-slate-600">Reassigned: {{ $rev->reassignment_reason }}</div>
                                @endif
                                @if ($rev->comment)
                                    <div class="text-slate-600">{{ $rev->comment }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        </div>
    </div>
</div>

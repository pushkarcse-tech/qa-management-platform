<div class="space-y-6">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    <x-ui.page-header :title="$ticket->code.' — '.$ticket->title">
        <x-slot:actions>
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
                <div class="whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $ticket->description }}</div>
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

            {{-- Authorized workflow actions --}}
            @php
                $canValidate = auth()->user()?->can('markValid', $ticket) || auth()->user()?->can('markInvalid', $ticket);
                $canDecideInvalid = auth()->user()?->can('acceptInvalid', $ticket) || auth()->user()?->can('sendBackInvalid', $ticket);
                $canResolve = auth()->user()?->can('resolve', $ticket);
                $canResume = auth()->user()?->can('resume', $ticket);
                $canReverify = auth()->user()?->can('reverify', $ticket);
                $canReopenClosed = auth()->user()?->can('reopenClosed', $ticket);
            @endphp

            @if ($canValidate || $canDecideInvalid || $canResolve || $canResume || $canReverify || $canReopenClosed)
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
                            </div>
                        @endif
                    </div>
                </x-ui.card>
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
                            <div class="mt-1.5 whitespace-pre-line text-sm text-slate-700">{{ $comment->body }}</div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No comments yet.</p>
                    @endforelse

                    @can('comment', $ticket)
                        <form wire:submit="postComment" class="space-y-2 border-t border-line pt-4">
                            <x-ui.textarea
                                label="Add a comment"
                                wire:model="commentBody"
                                rows="2"
                                placeholder="Write an update..."
                                :error="$errors->first('commentBody')"
                            />
                            <x-ui.button type="submit" variant="secondary" size="sm" wire:loading.attr="disabled">Post comment</x-ui.button>
                        </form>
                    @endcan
                </div>
            </x-ui.card>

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
                        <dt class="text-slate-500">Primary owner</dt>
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
            </x-ui.card>

            @can('assign', $ticket)
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Assign Primary Owner</h3>
                    </x-slot:header>
                    <form wire:submit="reassign" class="space-y-3">
                        <x-ui.select label="Developer" wire:model="assigneeId">
                            <option value="">Select member...</option>
                            @foreach ($activeMembers as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input label="Reason (optional)" wire:model="assignReason" placeholder="Handoff reason..." />
                        <x-ui.button type="submit" variant="secondary" size="sm" class="w-full">Assign owner</x-ui.button>
                    </form>
                </x-ui.card>
            @endcan

            @can('reassignReverification', $ticket)
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Reassign Reverification (D-10)</h3>
                        <p class="text-xs text-slate-500">QA Head only; mandatory reason recorded.</p>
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

<div class="space-y-6">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif
    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    <x-ui.page-header :title="$release->version.' — '.$release->name">
        <x-slot:actions>
            <x-ui.badge :variant="$release->status->badgeVariant()" dot>{{ $release->status->label() }}</x-ui.badge>
            @can('update', $release)
                <x-ui.button variant="secondary" size="sm" :href="route('projects.releases.edit', [$project, $release])">Edit</x-ui.button>
            @endcan
            <x-ui.button variant="secondary" size="sm" :href="route('projects.releases.index', $project)">All releases</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Release Readiness Summary --}}
    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-ui.stat label="Readiness" :value="$readiness['readinessPercent'].'%'" :meta="$readiness['closed'].' closed · '.$readiness['readyToClose'].' ready'" />
        <x-ui.stat label="Total tickets" :value="$readiness['total']" :meta="$readiness['open'].' open'" />
        <x-ui.stat label="Pending review" :value="$readiness['pendingReview']" meta="Ticket approvals" />
        <x-ui.stat label="Failed / Blocked" :value="$readiness['failedOrBlocked']" meta="Test case status" />
        <x-ui.stat label="Critical / High open" :value="$readiness['criticalHighOpen']" meta="Unresolved high-risk" />
    </dl>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($release->description)
                <x-ui.card>
                    <x-slot:header><h3 class="text-sm font-semibold text-slate-900">Release Notes</h3></x-slot:header>
                    <div class="qa-prose text-sm text-slate-700">{!! app(\App\Services\Content\RichTextSanitizer::class)->renderHtml($release->description) !!}</div>
                </x-ui.card>
            @endif

            @if ($transitions !== [] && (auth()->user()?->can('update', $release) || auth()->user()?->can('publish', $release)))
                <x-ui.card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-slate-900">Lifecycle Transition</h3>
                        <p class="text-xs text-slate-500">Transitions never auto-close tickets or approve executions. Reason mandatory for Cancel.</p>
                    </x-slot:header>
                    <div class="space-y-3">
                        <x-ui.input label="Note / reason" wire:model="transitionComment" placeholder="Optional note (mandatory for Cancel)..." />
                        <div class="flex flex-wrap gap-2">
                            @foreach ($transitions as $next)
                                @php($perm = $next === \App\Enums\ReleaseStatus::RELEASED ? 'publish' : 'update')
                                @can($perm, $release)
                                    <x-ui.button
                                        size="sm"
                                        :variant="$next === \App\Enums\ReleaseStatus::CANCELLED ? 'danger-outline' : ($next === \App\Enums\ReleaseStatus::RELEASED ? 'primary' : 'secondary')"
                                        wire:click="transitionStatus('{{ $next->value }}')"
                                    >
                                        Move to {{ $next->label() }}
                                    </x-ui.button>
                                @endcan
                            @endforeach
                        </div>
                    </div>
                </x-ui.card>
            @endif

            {{-- Associated Tickets --}}
            <x-ui.card :padded="false">
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">Associated Tickets</h3>
                    <p class="text-xs text-slate-500 tabular-nums">{{ $release->tickets->count() }} linked</p>
                </x-slot:header>

                @can('manageTickets', $release)
                    <form wire:submit="attachTicket" class="flex flex-col gap-2 border-b border-line bg-slate-50/70 px-5 py-3 sm:flex-row sm:items-center">
                        <select
                            wire:model="attachTicketId"
                            class="min-w-0 flex-1 rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900"
                        >
                            <option value="">Select a {{ $project->code }} ticket to associate...</option>
                            @foreach ($availableTickets as $t)
                                <option value="{{ $t->id }}">{{ $t->code }} — {{ $t->title }} ({{ $t->status->label() }})</option>
                            @endforeach
                        </select>
                        <x-ui.button type="submit" size="xs">Associate ticket</x-ui.button>
                    </form>
                @endcan

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-2.5">Ticket</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5">Severity</th>
                                <th class="px-5 py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line bg-white">
                            @forelse ($release->tickets as $ticket)
                                <tr>
                                    <td class="px-5 py-3">
                                        <a href="{{ route('projects.tickets.show', [$project, $ticket]) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                            <span class="font-mono text-brand-600">{{ $ticket->code }}</span>
                                            <span class="ml-1">{{ $ticket->title }}</span>
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <x-ui.badge :variant="$ticket->status->badgeVariant()" dot>{{ $ticket->status->label() }}</x-ui.badge>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $ticket->severity?->name ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        @can('manageTickets', $release)
                                            <x-ui.button variant="ghost" size="xs" wire:click="detachTicket({{ $ticket->id }})">Remove</x-ui.button>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-6 text-center text-xs text-slate-500">No tickets linked to this release yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>

            {{-- Release Attachments (reuses Batch 5 private attachment system: 10 files, 25 MB) --}}
            <livewire:attachments.attachment-manager
                :project="$project"
                :attachable-type="\App\Models\Attachment::TYPE_RELEASE"
                :attachable-id="$release->id"
                heading="Release Artifacts & Documents"
                :key="'release-attachments-'.$release->id"
            />
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <x-slot:header><h3 class="text-sm font-semibold text-slate-900">Metadata</h3></x-slot:header>
                <dl class="space-y-2.5 text-xs">
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Version</dt><dd class="font-mono font-semibold">{{ $release->version }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Planned date</dt><dd class="tabular-nums">{{ $release->planned_release_date?->format('d M Y') ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Actual date</dt><dd class="tabular-nums">{{ $release->actual_release_date?->format('d M Y') ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Created by</dt><dd>{{ $release->creator?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Published by</dt><dd>{{ $release->publisher?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Awaiting testing</dt><dd class="tabular-nums">{{ $readiness['awaitingTesting'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Awaiting exec review</dt><dd class="tabular-nums">{{ $readiness['awaitingExecReview'] }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card :padded="false">
                <x-slot:header><h3 class="text-sm font-semibold text-slate-900">Status History</h3></x-slot:header>
                <div class="divide-y divide-line text-xs">
                    @foreach ($release->statusHistory as $event)
                        <div class="px-5 py-3 space-y-0.5">
                            <div class="font-medium text-slate-900">
                                {{ $event->from_status ? ucwords(str_replace('_', ' ', $event->from_status)).' → ' : '' }}{{ ucwords(str_replace('_', ' ', $event->to_status)) }}
                            </div>
                            @if ($event->comment)
                                <div class="text-slate-600">{{ $event->comment }}</div>
                            @endif
                            <div class="tabular-nums text-slate-400">
                                by {{ $event->actor?->name ?? 'User' }} · {{ $event->created_at?->setTimezone($project->timezone)->format('d M Y, H:i') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    </div>
</div>
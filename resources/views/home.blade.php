<x-layouts.app title="Dashboard" :breadcrumbs="[['label' => 'Workspace'], ['label' => 'Dashboard']]">
    <x-ui.page-header
        :title="'Welcome back, '.$user->name"
        description="Real-time operational overview scoped strictly to your active roles and project memberships."
    />

    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat
            label="My active projects"
            :value="$memberProjectsCount"
            meta="Projects with active membership"
        />
        <x-ui.stat
            label="Unread project chats"
            :value="$unreadChats"
            meta="Across active memberships"
        />
        @if ($activeUsersCount !== null)
            <x-ui.stat
                label="Active users"
                :value="$activeUsersCount"
                meta="Organization-wide"
            />
        @endif
        @if ($pendingInvitationsCount !== null)
            <x-ui.stat
                label="Pending invitations"
                :value="$pendingInvitationsCount"
                meta="72-hour single-use links"
            />
        @endif
    </dl>

    @if ($managerStats !== null)
        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-900">QA Manager Overview</h3>
                <div class="flex gap-2">
                    <x-ui.button variant="secondary" size="xs" :href="route('approvals.index')">Approval Inbox</x-ui.button>
                    <x-ui.button variant="secondary" size="xs" :href="route('projects.index')">Projects</x-ui.button>
                </div>
            </div>
            <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <a href="{{ route('approvals.index') }}" class="block transition-colors hover:border-brand-200">
                    <x-ui.stat label="Tickets awaiting review" :value="$managerStats['ticketsPendingReview']" meta="Open Approval Inbox" />
                </a>
                <a href="{{ route('tickets.index', ['review' => 'needs_clarification']) }}" class="block">
                    <x-ui.stat label="Needs clarification" :value="$managerStats['ticketsClarification']" meta="Returned to creator" />
                </a>
                <a href="{{ route('analytics.index') }}" class="block">
                    <x-ui.stat label="Pending execution reviews" :value="$managerStats['pendingExecutionReviews']" meta="Awaiting QA Manager sign-off" />
                </a>
                <a href="{{ route('analytics.index') }}" class="block">
                    <x-ui.stat label="Unassigned test cases" :value="$managerStats['unassignedCases']" meta="Ready for tester assignment" />
                </a>
                <a href="{{ route('analytics.index') }}" class="block">
                    <x-ui.stat label="Retests requested" :value="$managerStats['retestsRequested']" meta="Returned for re-execution" />
                </a>
                <a href="{{ route('tickets.index', ['review' => 'approved']) }}" class="block">
                    <x-ui.stat label="Ready for final closure" :value="$managerStats['readyToClose']" meta="All test cases accepted" />
                </a>
            </dl>
        </section>
    @endif

    @if ($testerStats !== null)
        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-900">QA Tester Workspace</h3>
                <div class="flex gap-2">
                    <x-ui.button variant="secondary" size="xs" :href="route('test-cases.mine')">My Test Cases</x-ui.button>
                    <x-ui.button variant="secondary" size="xs" :href="route('chat.index')">Project Chat</x-ui.button>
                </div>
            </div>
            <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('tickets.index', ['assignee' => 'me']) }}" class="block">
                    <x-ui.stat label="Assigned tickets" :value="$testerStats['assignedTickets']" meta="Active tickets assigned to me" />
                </a>
                <a href="{{ route('test-cases.mine') }}" class="block">
                    <x-ui.stat label="Assigned test cases" :value="$testerStats['assignedCases']" meta="Across authorized projects" />
                </a>
                <a href="{{ route('test-cases.mine') }}" class="block">
                    <x-ui.stat label="Pending executions" :value="$testerStats['pendingExecutions']" meta="Ready to execute" />
                </a>
                <a href="{{ route('test-cases.mine') }}" class="block">
                    <x-ui.stat label="Retests requested" :value="$testerStats['retestsRequested']" meta="Needs fresh run" />
                </a>
            </dl>
            @if ($testerStats['clarificationTickets'] > 0)
                <x-ui.alert variant="warning">
                    You have <strong>{{ $testerStats['clarificationTickets'] }}</strong> {{ \Illuminate\Support\Str::plural('ticket', $testerStats['clarificationTickets']) }} returned for clarification.
                    <a href="{{ route('tickets.index', ['review' => 'needs_clarification']) }}" class="ml-1 font-medium underline">Review tickets &rarr;</a>
                </x-ui.alert>
            @endif
        </section>
    @endif

    @if ($canViewUsers || $canManageRoles || $canViewAudit)
        <div class="grid gap-4 md:grid-cols-3">
            @if ($canViewUsers)
                <a href="{{ route('admin.users.index') }}" class="group rounded-lg border border-line bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-colors hover:border-brand-200 hover:bg-brand-50/20">
                    <h3 class="text-sm font-semibold text-slate-900">User Management</h3>
                    <p class="mt-1 text-xs text-slate-500">Send invitations, manage active accounts, and assign global roles.</p>
                </a>
            @endif

            @if ($canManageRoles)
                <a href="{{ route('admin.roles.index') }}" class="group rounded-lg border border-line bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-colors hover:border-brand-200 hover:bg-brand-50/20">
                    <h3 class="text-sm font-semibold text-slate-900">Roles &amp; Permissions</h3>
                    <p class="mt-1 text-xs text-slate-500">Manage the permission matrix and review the D-05 bypass allowlist.</p>
                </a>
            @endif

            @if ($canViewAudit)
                <a href="{{ route('admin.audit-logs.index') }}" class="group rounded-lg border border-line bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-colors hover:border-brand-200 hover:bg-brand-50/20">
                    <h3 class="text-sm font-semibold text-slate-900">Audit Logs</h3>
                    <p class="mt-1 text-xs text-slate-500">Inspect append-only authentication and privileged access events.</p>
                </a>
            @endif
        </div>
    @endif

    @if ($canViewAudit)
        <x-ui.card :padded="false">
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">Recent Audit Activity</h3>
                <p class="text-xs text-slate-500">Latest recorded events from the append-only audit log.</p>
            </x-slot:header>
            <x-slot:actions>
                <x-ui.button variant="secondary" size="sm" :href="route('admin.audit-logs.index')">View all</x-ui.button>
            </x-slot:actions>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5">Timestamp (IST)</th>
                            <th class="px-5 py-2.5">Event</th>
                            <th class="px-5 py-2.5">Actor</th>
                            <th class="px-5 py-2.5">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($recentAuditLogs as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-2.5 text-xs tabular-nums text-slate-600">
                                    {{ $log->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, H:i:s') }}
                                </td>
                                <td class="px-5 py-2.5">
                                    <x-ui.badge variant="neutral" mono>{{ $log->action }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-2.5 text-xs text-slate-700">{{ $log->actor?->email ?? 'System' }}</td>
                                <td class="px-5 py-2.5 font-mono text-xs text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-xs text-slate-500">
                                    No audit events recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</x-layouts.app>

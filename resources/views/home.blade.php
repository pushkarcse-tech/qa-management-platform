<x-layouts.app title="Dashboard" :breadcrumbs="[['label' => 'Workspace'], ['label' => 'Dashboard']]">
    {{-- Command Center Hero Strip --}}
    <div class="manga-panel manga-speed-strip manga-enter p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <span class="manga-kicker">QA Command Panel</span>
                <h2 class="manga-display mt-2 text-xl text-[#1a1a1a] sm:text-2xl">
                    Welcome back, {{ $user->name }}
                </h2>
                <p class="mt-1 text-xs font-medium text-[#525252] sm:text-sm">
                    Live operational overview scoped strictly to your active roles and project memberships.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" size="sm" :href="route('projects.index')">Projects</x-ui.button>
                <x-ui.button variant="secondary" size="sm" :href="route('chat.index')">Project Chat</x-ui.button>
                @if ($managerStats !== null)
                    <x-ui.button size="sm" :href="route('approvals.index')">Approval Inbox</x-ui.button>
                @elseif ($testerStats !== null)
                    <x-ui.button size="sm" :href="route('test-cases.mine')">My Test Cases</x-ui.button>
                @endif
            </div>
        </div>
    </div>

    {{-- Top Workspace Strip --}}
    <dl class="manga-enter manga-enter-delay-1 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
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

    {{-- Asymmetric QA Manager Command Center --}}
    @if ($managerStats !== null)
        <section class="manga-enter manga-enter-delay-2 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="manga-kicker">Panel 01</span>
                    <h3 class="manga-display text-base text-[#1a1a1a]">QA Manager Overview</h3>
                </div>
                <div class="flex gap-2">
                    <x-ui.button variant="secondary" size="xs" :href="route('approvals.index')">Approval Inbox</x-ui.button>
                    <x-ui.button variant="secondary" size="xs" :href="route('analytics.index')">Analytics</x-ui.button>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-12">
                {{-- Prominent Primary Action Panel --}}
                <a href="{{ route('approvals.index') }}" class="manga-panel manga-panel-lift flex flex-col justify-between bg-[#1a1a1a] p-5 text-white lg:col-span-5">
                    <div>
                        <span class="manga-kicker manga-kicker-light">Priority Queue</span>
                        <div class="manga-display mt-3 text-4xl tabular-nums text-white">{{ $managerStats['ticketsPendingReview'] }}</div>
                        <div class="mt-1 text-sm font-bold text-white">Tickets awaiting review</div>
                        <p class="mt-1 text-xs text-[#cccccc]">Approve, reject, or return tickets for clarification in the Approval Inbox.</p>
                    </div>
                    <div class="mt-4 inline-flex items-center gap-1 font-mono text-xs font-bold uppercase tracking-wider text-white underline underline-offset-4">
                        Open Approval Inbox &rarr;
                    </div>
                </a>

                {{-- Asymmetric Secondary Metric Grid --}}
                <dl class="grid gap-4 sm:grid-cols-2 lg:col-span-7">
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
                </dl>
            </div>

            <a href="{{ route('tickets.index', ['review' => 'approved']) }}" class="manga-panel-sm manga-panel-lift manga-screentone flex items-center justify-between gap-4 px-5 py-3.5">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#525252]">Final Closure Gate</div>
                    <div class="manga-display text-base text-[#1a1a1a]">
                        {{ $managerStats['readyToClose'] }} {{ \Illuminate\Support\Str::plural('ticket', $managerStats['readyToClose']) }} ready for final closure
                    </div>
                </div>
                <span class="manga-kicker">Inspect &rarr;</span>
            </a>
        </section>
    @endif

    {{-- Asymmetric QA Tester Operational Workbench --}}
    @if ($testerStats !== null)
        <section class="manga-enter manga-enter-delay-2 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="manga-kicker">Workbench</span>
                    <h3 class="manga-display text-base text-[#1a1a1a]">QA Tester Workspace</h3>
                </div>
                <div class="flex gap-2">
                    <x-ui.button variant="secondary" size="xs" :href="route('test-cases.mine')">My Test Cases</x-ui.button>
                    <x-ui.button variant="secondary" size="xs" :href="route('chat.index')">Project Chat</x-ui.button>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-12">
                <a href="{{ route('test-cases.mine') }}" class="manga-panel manga-panel-lift flex flex-col justify-between bg-[#1a1a1a] p-5 text-white lg:col-span-5">
                    <div>
                        <span class="manga-kicker manga-kicker-light">Assigned Cases</span>
                        <div class="manga-display mt-3 text-4xl tabular-nums text-white">{{ $testerStats['assignedCases'] }}</div>
                        <div class="mt-1 text-sm font-bold text-white">Test cases assigned to you</div>
                        <p class="mt-1 text-xs text-[#cccccc]">Open your test cases to execute runs, record observations, and upload evidence.</p>
                    </div>
                    <div class="mt-4 inline-flex items-center gap-1 font-mono text-xs font-bold uppercase tracking-wider text-white underline underline-offset-4">
                        Open My Test Cases &rarr;
                    </div>
                </a>

                <dl class="grid gap-4 sm:grid-cols-3 lg:col-span-7">
                    <a href="{{ route('tickets.index', ['assignee' => 'me']) }}" class="block">
                        <x-ui.stat label="Assigned tickets" :value="$testerStats['assignedTickets']" meta="Active tickets assigned to me" />
                    </a>
                    <a href="{{ route('test-cases.mine') }}" class="block">
                        <x-ui.stat label="Pending executions" :value="$testerStats['pendingExecutions']" meta="Ready to execute" />
                    </a>
                    <a href="{{ route('test-cases.mine') }}" class="block">
                        <x-ui.stat label="Retests requested" :value="$testerStats['retestsRequested']" meta="Needs fresh run" />
                    </a>
                </dl>
            </div>

            @if ($testerStats['clarificationTickets'] > 0)
                <x-ui.alert variant="warning">
                    You have <strong>{{ $testerStats['clarificationTickets'] }}</strong> {{ \Illuminate\Support\Str::plural('ticket', $testerStats['clarificationTickets']) }} returned for clarification.
                    <a href="{{ route('tickets.index', ['review' => 'needs_clarification']) }}" class="ml-1 font-bold underline">Review tickets &rarr;</a>
                </x-ui.alert>
            @endif
        </section>
    @endif

    {{-- Administration Shortcut Panels (Audit Trail lives strictly in its dedicated sidebar link) --}}
    @if ($canViewUsers || $canManageRoles)
        <section class="manga-enter manga-enter-delay-2 space-y-3">
            <div class="flex items-center gap-2">
                <span class="manga-kicker manga-kicker-light">Global Admin</span>
                <h3 class="manga-display text-base text-[#1a1a1a]">Administration Console</h3>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                @if ($canViewUsers)
                    <a href="{{ route('admin.users.index') }}" class="manga-panel-sm manga-panel-lift block p-5">
                        <h3 class="manga-display text-sm text-[#1a1a1a]">User Management</h3>
                        <p class="mt-1 text-xs text-[#525252]">Send invitations, manage active accounts, and assign global roles.</p>
                    </a>
                @endif

                @if ($canManageRoles)
                    <a href="{{ route('admin.roles.index') }}" class="manga-panel-sm manga-panel-lift block p-5">
                        <h3 class="manga-display text-sm text-[#1a1a1a]">Roles &amp; Permissions</h3>
                        <p class="mt-1 text-xs text-[#525252]">Manage the permission matrix and review authorized administrative access rules.</p>
                    </a>
                @endif
            </div>
        </section>
    @endif
</x-layouts.app>
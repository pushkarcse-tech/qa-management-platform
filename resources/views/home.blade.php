<x-layouts.app title="Dashboard" :breadcrumbs="[['label' => 'Workspace'], ['label' => 'Dashboard']]">
    <x-ui.page-header
        :title="'Welcome back, '.$user->name"
        description="Your workspace overview showing real account, access, and administration data."
    />

    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat
            label="Email verification"
            :value="$user->email_verified_at ? 'Verified' : 'Unverified'"
            :meta="$user->email"
        />
        <x-ui.stat
            label="Global roles"
            :value="$globalRoles->count()"
            :meta="$globalRoles->isNotEmpty() ? $globalRoles->pluck('name')->implode(', ') : 'No global roles'"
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

    @if ($canViewUsers || $canManageRoles || $canViewAudit)
        <div class="grid gap-4 md:grid-cols-3">
            @if ($canViewUsers)
                <a href="{{ route('admin.users.index') }}" class="group rounded-lg border border-line bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-colors hover:border-brand-200 hover:bg-brand-50/20">
                    <div class="flex items-center justify-between">
                        <span class="flex h-8 w-8 items-center justify-center rounded-md bg-brand-50 text-brand-600">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" />
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </span>
                        <span class="text-xs font-medium text-brand-600 opacity-0 transition-opacity group-hover:opacity-100">Open &rarr;</span>
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">User Management</h3>
                    <p class="mt-1 text-xs text-slate-500">Send invitations, manage active accounts, and assign global roles.</p>
                </a>
            @endif

            @if ($canManageRoles)
                <a href="{{ route('admin.roles.index') }}" class="group rounded-lg border border-line bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-colors hover:border-brand-200 hover:bg-brand-50/20">
                    <div class="flex items-center justify-between">
                        <span class="flex h-8 w-8 items-center justify-center rounded-md bg-brand-50 text-brand-600">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                            </svg>
                        </span>
                        <span class="text-xs font-medium text-brand-600 opacity-0 transition-opacity group-hover:opacity-100">Open &rarr;</span>
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">Roles &amp; Permissions</h3>
                    <p class="mt-1 text-xs text-slate-500">Review global vs. project-template roles and the D-05 bypass allowlist.</p>
                </a>
            @endif

            @if ($canViewAudit)
                <a href="{{ route('admin.audit-logs.index') }}" class="group rounded-lg border border-line bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-colors hover:border-brand-200 hover:bg-brand-50/20">
                    <div class="flex items-center justify-between">
                        <span class="flex h-8 w-8 items-center justify-center rounded-md bg-brand-50 text-brand-600">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 8v4l3 3" /><circle cx="12" cy="12" r="9" />
                            </svg>
                        </span>
                        <span class="text-xs font-medium text-brand-600 opacity-0 transition-opacity group-hover:opacity-100">Open &rarr;</span>
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">Audit Logs</h3>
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

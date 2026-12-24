<x-layouts.app title="Overview">
    <div class="space-y-6">
        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="text-base font-semibold text-slate-900">Welcome, {{ $user->name }}</h2>
            <p class="mt-1 text-sm text-slate-600">
                Phase 1 (Foundation &amp; Identity) is active. Projects, tickets, approvals, discussions, releases, and reports will be added in subsequent approved phases.
            </p>

            <dl class="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3 text-sm">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Email</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Verification</dt>
                    <dd class="mt-1 font-medium text-slate-900">
                        {{ $user->email_verified_at ? 'Verified' : 'Unverified' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Global Roles</dt>
                    <dd class="mt-1 flex flex-wrap gap-1.5">
                        @forelse ($globalRoles as $role)
                            <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $role->name }}</span>
                        @empty
                            <span class="text-slate-500">None assigned</span>
                        @endforelse
                    </dd>
                </div>
            </dl>
        </section>

        @if ($canViewUsers || $canManageRoles || $canViewAudit)
            <section class="grid gap-4 sm:grid-cols-3">
                @if ($canViewUsers)
                    <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
                        <h3 class="text-sm font-semibold text-slate-900">Users &amp; Invitations</h3>
                        <p class="mt-1 text-xs text-slate-500">Invite teammates, manage active accounts, and assign global roles.</p>
                    </a>
                @endif
                @if ($canManageRoles)
                    <a href="{{ route('admin.roles.index') }}" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
                        <h3 class="text-sm font-semibold text-slate-900">Roles &amp; Permissions</h3>
                        <p class="mt-1 text-xs text-slate-500">Inspect global roles, project templates, and the D-05 bypass allowlist.</p>
                    </a>
                @endif
                @if ($canViewAudit)
                    <a href="{{ route('admin.audit-logs.index') }}" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
                        <h3 class="text-sm font-semibold text-slate-900">Audit Logs</h3>
                        <p class="mt-1 text-xs text-slate-500">Review append-only authentication and administration events.</p>
                    </a>
                @endif
            </section>
        @endif
    </div>
</x-layouts.app>

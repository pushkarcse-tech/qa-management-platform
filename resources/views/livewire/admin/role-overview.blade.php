<div class="space-y-6">
    <section class="rounded-lg border border-slate-200 bg-white p-5">
        <h2 class="text-sm font-semibold text-slate-900">Confirmed D-05 Global Bypass Allowlist</h2>
        <p class="mt-1 text-xs text-slate-500">
            Super Admin may bypass project membership only for these 8 explicitly enumerated permissions.
            Every bypass is audited. <code class="font-mono">project.member.manage</code> does not grant access to tickets, attachments, releases, or private chat history.
        </p>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ($bypassPermissions as $perm)
                <span class="rounded bg-amber-50 px-2.5 py-1 font-mono text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-200">
                    {{ $perm }}
                </span>
            @endforeach
        </div>
    </section>

    <section class="space-y-4">
        <h2 class="text-sm font-semibold text-slate-900">Global Roles (Scope ID: 0)</h2>
        @forelse ($globalRoles as $role)
            <div class="rounded-lg border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900">{{ $role->name }}</h3>
                    <span class="text-xs text-slate-500">{{ $role->permissions->count() }} permissions</span>
                </div>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($role->permissions->sortBy('name') as $permission)
                        <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700">{{ $permission->name }}</span>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">No global roles seeded.</p>
        @endforelse
    </section>

    <section class="space-y-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Project Role Templates</h2>
            <p class="text-xs text-slate-500">Assignable per project once Phase 2 project membership management is implemented. Cannot be assigned in global scope.</p>
        </div>
        @forelse ($projectTemplateRoles as $role)
            <div class="rounded-lg border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900">{{ $role->name }}</h3>
                    <span class="text-xs text-slate-500">{{ $role->permissions->count() }} permissions</span>
                </div>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($role->permissions->sortBy('name') as $permission)
                        <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700">{{ $permission->name }}</span>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">No project role templates seeded.</p>
        @endforelse
    </section>
</div>

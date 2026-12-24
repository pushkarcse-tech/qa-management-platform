<div class="space-y-6">
    <x-ui.card>
        <x-slot:header>
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-semibold text-slate-900">D-05 Global Super Admin Bypass Allowlist</h3>
                <x-ui.badge variant="warning">Audited</x-ui.badge>
            </div>
            <p class="mt-0.5 text-xs text-slate-500">
                Super Admin may bypass project membership only for these 8 explicitly enumerated permissions.
                <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[11px] text-slate-800">project.member.manage</code>
                never grants access to project tickets, attachments, releases, or private chat history.
            </p>
        </x-slot:header>

        <div class="flex flex-wrap gap-2">
            @foreach ($bypassPermissions as $perm)
                <x-ui.badge variant="warning" mono>{{ $perm }}</x-ui.badge>
            @endforeach
        </div>
    </x-ui.card>

    <div class="space-y-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-900">Global Administrative Roles</h3>
            <p class="text-xs text-slate-500">Stored under scope ID <code class="font-mono">0</code>. Separate from project membership.</p>
        </div>

        <div class="grid gap-4">
            @forelse ($globalRoles as $role)
                <x-ui.card>
                    <x-slot:header>
                        <div class="flex items-center gap-2.5">
                            <h4 class="text-sm font-semibold text-slate-900">{{ $role->name }}</h4>
                            <x-ui.badge variant="primary">Global</x-ui.badge>
                        </div>
                    </x-slot:header>
                    <x-slot:actions>
                        <span class="text-xs tabular-nums text-slate-500">{{ $role->permissions->count() }} permissions</span>
                    </x-slot:actions>

                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($role->permissions->sortBy('name') as $permission)
                            <x-ui.badge variant="neutral" mono>{{ $permission->name }}</x-ui.badge>
                        @endforeach
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card>
                    <x-ui.empty-state title="No global roles seeded" description="Run the role and permission seeder to initialize defaults." />
                </x-ui.card>
            @endforelse
        </div>
    </div>

    <div class="space-y-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-900">Project-Template Roles</h3>
            <p class="text-xs text-slate-500">Reusable templates assignable strictly within a project scope. Cannot be assigned globally.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            @forelse ($projectTemplateRoles as $role)
                <x-ui.card>
                    <x-slot:header>
                        <div class="flex items-center gap-2.5">
                            <h4 class="text-sm font-semibold text-slate-900">{{ $role->name }}</h4>
                            <x-ui.badge variant="info">Project Template</x-ui.badge>
                        </div>
                    </x-slot:header>
                    <x-slot:actions>
                        <span class="text-xs tabular-nums text-slate-500">{{ $role->permissions->count() }} permissions</span>
                    </x-slot:actions>

                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($role->permissions->sortBy('name') as $permission)
                            <x-ui.badge variant="neutral" mono>{{ $permission->name }}</x-ui.badge>
                        @endforeach
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card class="md:col-span-2">
                    <x-ui.empty-state title="No project role templates seeded" description="Run the role and permission seeder to initialize defaults." />
                </x-ui.card>
            @endforelse
        </div>
    </div>
</div>

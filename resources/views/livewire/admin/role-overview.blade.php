<div class="space-y-6">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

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

    {{-- Interactive Permission Matrix --}}
    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">Role &amp; Permission Matrix</h3>
            <p class="text-xs text-slate-500">
                Global roles accept global-only permissions; project-template roles accept scoped permissions only (D-05 enforced server-side).
                All changes are audited.
            </p>
        </x-slot:header>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="sticky left-0 z-10 bg-slate-50 px-5 py-3">Permission</th>
                        @foreach ($globalRoles as $role)
                            <th class="px-4 py-3 text-center">
                                <div>{{ $role->name }}</div>
                                <x-ui.badge variant="primary" class="mt-1">Global</x-ui.badge>
                            </th>
                        @endforeach
                        @foreach ($projectTemplateRoles as $role)
                            <th class="px-4 py-3 text-center">
                                <div>{{ $role->name }}</div>
                                <x-ui.badge variant="info" class="mt-1">Project</x-ui.badge>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @foreach ($permissionGroups as $groupName => $permissions)
                        <tr class="bg-slate-50/70">
                            <td colspan="{{ 1 + $globalRoles->count() + $projectTemplateRoles->count() }}" class="px-5 py-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                {{ $groupName }}
                            </td>
                        </tr>
                        @foreach ($permissions as $permission)
                            @php($isGlobalPerm = \App\Enums\PermissionKey::isGlobalOnly($permission->value))
                            <tr class="hover:bg-slate-50/50">
                                <td class="sticky left-0 bg-white px-5 py-2 font-mono text-xs text-slate-800">
                                    {{ $permission->value }}
                                    @if (\App\Enums\GlobalBypassPermission::allows($permission->value))
                                        <span class="ml-1.5 rounded bg-amber-50 px-1 py-0.5 font-sans text-[10px] font-medium text-amber-700 ring-1 ring-inset ring-amber-200">D-05</span>
                                    @endif
                                </td>

                                @foreach ($globalRoles as $role)
                                    @php($checked = in_array($permission->value, $matrix[$role->id] ?? [], true))
                                    <td class="px-4 py-2 text-center">
                                        @if ($isGlobalPerm)
                                            <input
                                                type="checkbox"
                                                @checked($checked)
                                                wire:click="togglePermission({{ $role->id }}, '{{ $permission->value }}')"
                                                aria-label="{{ $role->name }} — {{ $permission->value }}"
                                                class="h-4 w-4 cursor-pointer rounded border-line-strong text-brand-600 focus:ring-brand-500"
                                            >
                                        @else
                                            <span class="text-slate-300" title="Global roles cannot hold project content permissions (D-05)">—</span>
                                        @endif
                                    </td>
                                @endforeach

                                @foreach ($projectTemplateRoles as $role)
                                    @php($checked = in_array($permission->value, $matrix[$role->id] ?? [], true))
                                    <td class="px-4 py-2 text-center">
                                        @if (! $isGlobalPerm)
                                            <input
                                                type="checkbox"
                                                @checked($checked)
                                                wire:click="togglePermission({{ $role->id }}, '{{ $permission->value }}')"
                                                aria-label="{{ $role->name }} — {{ $permission->value }}"
                                                class="h-4 w-4 cursor-pointer rounded border-line-strong text-brand-600 focus:ring-brand-500"
                                            >
                                        @else
                                            <span class="text-slate-300" title="Project templates cannot hold global administrative permissions (D-05)">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>

    @if ($legacyRoles->isNotEmpty())
        <x-ui.alert variant="info" title="Legacy roles preserved for historical records">
            The following former roles remain in the database to preserve existing audit and membership history, but are excluded from new project assignments:
            <span class="font-medium">{{ $legacyRoles->pluck('name')->implode(', ') }}</span>.
            <strong>QA Head</strong> and <strong>Project Manager</strong> were consolidated into <strong>QA Manager</strong>.
        </x-ui.alert>
    @endif
</div>

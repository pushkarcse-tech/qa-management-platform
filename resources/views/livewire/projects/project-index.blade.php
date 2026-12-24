<div class="space-y-4">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">Projects Directory</h3>
            <p class="text-xs text-slate-500 tabular-nums">{{ $projects->total() }} {{ \Illuminate\Support\Str::plural('project', $projects->total()) }}</p>
        </x-slot:header>
        <x-slot:actions>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name or code..."
                class="w-full rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-52"
            >
            <select
                wire:model.live="statusFilter"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                <option value="active">Active</option>
                <option value="archived">Archived</option>
                <option value="all">All statuses</option>
            </select>
            @if ($canCreate)
                <x-ui.button size="sm" :href="route('projects.create')">New project</x-ui.button>
            @endif
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Project</th>
                        <th class="px-5 py-2.5">Code</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Members</th>
                        <th class="px-5 py-2.5">Timezone</th>
                        <th class="px-5 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @forelse ($projects as $project)
                        @php($access = $accessMap[$project->id] ?? [])
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                @if ($access['canView'] ?? false)
                                    <a href="{{ route('projects.show', $project) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                        {{ $project->name }}
                                    </a>
                                @else
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-slate-900">{{ $project->name }}</span>
                                        <x-ui.badge variant="neutral">Metadata only</x-ui.badge>
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <x-ui.badge variant="primary" mono>{{ $project->code }}</x-ui.badge>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                @if ($project->isArchived())
                                    <x-ui.badge variant="warning" dot>Archived</x-ui.badge>
                                @else
                                    <x-ui.badge variant="success" dot>Active</x-ui.badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs tabular-nums text-slate-600">
                                {{ $project->active_members_count }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-600">
                                {{ $project->timezone }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($access['canView'] ?? false)
                                        <x-ui.button variant="ghost" size="xs" :href="route('projects.show', $project)">Open</x-ui.button>
                                    @endif
                                    @if ($access['canUpdate'] ?? false)
                                        <x-ui.button variant="ghost" size="xs" :href="route('projects.settings', $project)">Settings</x-ui.button>
                                    @endif
                                    @if ($access['canManageMembers'] ?? false)
                                        <x-ui.button variant="secondary" size="xs" :href="route('projects.members', $project)">Members</x-ui.button>
                                    @endif
                                    @if ($access['canArchive'] ?? false)
                                        @if ($project->isArchived())
                                            <x-ui.button
                                                variant="secondary"
                                                size="xs"
                                                wire:click="restore({{ $project->id }})"
                                                wire:confirm="Restore project {{ $project->code }} to active status?"
                                            >
                                                Restore
                                            </x-ui.button>
                                        @else
                                            <x-ui.button
                                                variant="danger-outline"
                                                size="xs"
                                                wire:click="archive({{ $project->id }})"
                                                wire:confirm="Archive project {{ $project->code }}? Historical records are preserved (D-25)."
                                            >
                                                Archive
                                            </x-ui.button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state
                                    title="No projects to display"
                                    description="{{ $canCreate ? 'Create your first project to get started.' : 'You have not been added to any matching projects yet.' }}"
                                >
                                    @if ($canCreate)
                                        <x-slot:action>
                                            <x-ui.button size="sm" :href="route('projects.create')">New project</x-ui.button>
                                        </x-slot:action>
                                    @endif
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($projects->hasPages())
            <x-slot:footer>
                {{ $projects->links() }}
            </x-slot:footer>
        @endif
    </x-ui.card>
</div>

<x-layouts.app
    :title="$project->code.' — '.$project->name"
    :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code]]"
>
    <x-ui.page-header :title="$project->name" :description="$project->description ?: 'No description provided yet.'">
        <x-slot:actions>
            @if ($project->isArchived())
                <x-ui.badge variant="warning" dot>Archived</x-ui.badge>
            @else
                <x-ui.badge variant="success" dot>Active</x-ui.badge>
            @endif
            @can('viewAny', [\App\Models\Ticket::class, $project])
                <x-ui.button size="sm" :href="route('projects.tickets.index', $project)">Tickets</x-ui.button>
            @endcan
            @if (app(\App\Services\Authorization\PermissionScopeService::class)->hasActiveProjectPermission(auth()->user(), $project, \App\Enums\PermissionKey::TEST_CASE_ASSIGN) || app(\App\Services\Authorization\PermissionScopeService::class)->hasActiveProjectPermission(auth()->user(), $project, \App\Enums\PermissionKey::TEST_EXECUTION_REVIEW))
                <x-ui.button variant="secondary" size="sm" :href="route('projects.testing.overview', $project)">Testing</x-ui.button>
            @endif
            @if (app(\App\Services\Chat\ProjectChatService::class)->activeMembership(auth()->user(), $project) !== null)
                <x-ui.button variant="secondary" size="sm" :href="route('projects.chat', $project)">Chat</x-ui.button>
            @endif
            @can('viewAny', [\App\Models\Release::class, $project])
                <x-ui.button variant="secondary" size="sm" :href="route('projects.releases.index', $project)">Releases</x-ui.button>
            @endcan
            <x-ui.button variant="secondary" size="sm" :href="route('projects.attachments', $project)">Attachments</x-ui.button>
            @if ($canUpdate)
                <x-ui.button variant="secondary" size="sm" :href="route('projects.settings', $project)">Settings</x-ui.button>
            @endif
            @if ($canManageMembers)
                <x-ui.button variant="secondary" size="sm" :href="route('projects.members', $project)">Members</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat label="Project code" :value="$project->code" meta="Immutable identifier" />
        <x-ui.stat label="Active members" :value="$memberCount" meta="Scoped access" />
        <x-ui.stat label="Display timezone" :value="$project->timezone" meta="Stored in UTC" />
        <x-ui.stat label="My project roles" :value="$myRoles->count()" :meta="$myRoles->pluck('name')->implode(', ') ?: 'None'" />
    </dl>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card>
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">Severities &amp; Priorities</h3>
                <p class="text-xs text-slate-500">Configured defaults for this project (D-18).</p>
            </x-slot:header>
            <div class="space-y-4">
                <div>
                    <div class="mb-1.5 text-xs font-medium text-slate-500">Severities</div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($project->severities->where('is_active', true) as $severity)
                            <x-ui.badge variant="neutral">{{ $severity->name }}</x-ui.badge>
                        @endforeach
                    </div>
                </div>
                <div>
                    <div class="mb-1.5 text-xs font-medium text-slate-500">Priorities</div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($project->priorities->where('is_active', true) as $priority)
                            <x-ui.badge variant="primary">{{ $priority->name }}</x-ui.badge>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">Modules &amp; Environments</h3>
                <p class="text-xs text-slate-500">Used across tickets and QA workflows in this project.</p>
            </x-slot:header>
            <div class="space-y-4">
                <div>
                    <div class="mb-1.5 text-xs font-medium text-slate-500">Modules</div>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($project->modules->where('is_active', true) as $module)
                            <x-ui.badge variant="info">{{ $module->name }}</x-ui.badge>
                        @empty
                            <span class="text-xs text-slate-400">No modules configured yet.</span>
                        @endforelse
                    </div>
                </div>
                <div>
                    <div class="mb-1.5 text-xs font-medium text-slate-500">Environments</div>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($project->environments->where('is_active', true) as $env)
                            <x-ui.badge variant="neutral">{{ $env->name }}</x-ui.badge>
                        @empty
                            <span class="text-xs text-slate-400">No environments configured.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>

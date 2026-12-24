<div class="space-y-6">
    @if (! $canViewProjectContent)
        <x-ui.alert variant="warning" title="Membership management only (D-05)">
            You are accessing this page via global <code class="font-mono text-xs">project.member.manage</code>. You do not have access to this project's overview, tickets, attachments, releases, or private chat history unless you are an active project member.
        </x-ui.alert>
    @endif

    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    <x-ui.card>
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">Add Project Member</h3>
            <p class="text-xs text-slate-500">Only active organization users can be added. Assign one or more project-template roles (D-04 union).</p>
        </x-slot:header>

        <form wire:submit="addMember" class="space-y-4">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.select
                    label="User"
                    id="selectedUserId"
                    wire:model="selectedUserId"
                    :error="$errors->first('selectedUserId')"
                >
                    <option value="">Select an active user...</option>
                    @foreach ($availableUsers as $candidate)
                        <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->email }})</option>
                    @endforeach
                </x-ui.select>

                <div>
                    <span class="mb-1.5 block text-xs font-medium text-slate-700">Project roles</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($projectRoles as $role)
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-line bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                <input
                                    type="checkbox"
                                    wire:model="selectedRoleIds"
                                    value="{{ $role->id }}"
                                    class="h-3.5 w-3.5 rounded border-line-strong text-brand-600 focus:ring-brand-500"
                                >
                                <span>{{ $role->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('selectedRoleIds')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <x-ui.button type="submit" wire:loading.attr="disabled">Add member</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">Active Members</h3>
            <p class="text-xs text-slate-500 tabular-nums">{{ $activeMembers->count() }} active</p>
        </x-slot:header>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Member</th>
                        <th class="px-5 py-2.5">Account</th>
                        <th class="px-5 py-2.5">Project Roles</th>
                        <th class="px-5 py-2.5">Joined (IST)</th>
                        <th class="px-5 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @forelse ($activeMembers as $member)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <div class="font-medium text-slate-900">{{ $member->user?->name ?? 'Unknown' }}</div>
                                <div class="text-xs text-slate-500">{{ $member->user?->email }}</div>
                            </td>
                            <td class="px-5 py-3">
                                @if ($member->user?->is_active)
                                    <x-ui.badge variant="success" dot>Active</x-ui.badge>
                                @else
                                    <x-ui.badge variant="danger" dot>Deactivated</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($roleMap[$member->id] ?? [] as $roleName)
                                        <x-ui.badge variant="primary">{{ $roleName }}</x-ui.badge>
                                    @endforeach
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs tabular-nums text-slate-600">
                                {{ $member->joined_at->setTimezone('Asia/Kolkata')->format('d M Y, H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <x-ui.button variant="ghost" size="xs" wire:click="openEditModal({{ $member->id }})">Roles</x-ui.button>
                                    <x-ui.button
                                        variant="danger-outline"
                                        size="xs"
                                        wire:click="removeMember({{ $member->id }})"
                                        wire:confirm="Remove {{ $member->user?->name }} from {{ $project->code }}? All project access and roles are revoked immediately (D-26)."
                                    >
                                        Remove
                                    </x-ui.button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ui.empty-state
                                    title="No active members"
                                    description="Add existing users above to grant scoped access to this project."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    @if ($removedMembers->isNotEmpty())
        <x-ui.card :padded="false">
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">Removed Member History</h3>
                <p class="text-xs text-slate-500">Retained for auditability; removed members hold zero project roles or access.</p>
            </x-slot:header>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5">Former Member</th>
                            <th class="px-5 py-2.5">Removed By</th>
                            <th class="px-5 py-2.5">Removed At (IST)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-white">
                        @foreach ($removedMembers as $former)
                            <tr>
                                <td class="px-5 py-2.5 text-xs">
                                    <span class="font-medium text-slate-700">{{ $former->user?->name ?? 'Unknown' }}</span>
                                    <span class="ml-1 text-slate-400">{{ $former->user?->email }}</span>
                                </td>
                                <td class="px-5 py-2.5 text-xs text-slate-600">{{ $former->removedBy?->email ?? 'System' }}</td>
                                <td class="px-5 py-2.5 text-xs tabular-nums text-slate-600">
                                    {{ $former->removed_at?->setTimezone('Asia/Kolkata')->format('d M Y, H:i') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif

    @if ($editingMemberId !== null)
        <x-ui.modal
            :title="'Project roles — '.$editingMemberName"
            description="Effective permissions are the union of all selected roles (D-04)."
            closeAction="closeEditModal"
        >
            <div class="space-y-2">
                @foreach ($projectRoles as $role)
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-md border border-line px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                        <input
                            type="checkbox"
                            wire:model="editingRoleIds"
                            value="{{ $role->id }}"
                            class="h-4 w-4 rounded border-line-strong text-brand-600 focus:ring-brand-500"
                        >
                        <span class="font-medium text-slate-900">{{ $role->name }}</span>
                    </label>
                @endforeach
            </div>
            @error('editingRoleIds')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror

            <x-slot:footer>
                <x-ui.button variant="secondary" size="sm" wire:click="closeEditModal">Cancel</x-ui.button>
                <x-ui.button size="sm" wire:click="saveMemberRoles" wire:loading.attr="disabled">Save roles</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>

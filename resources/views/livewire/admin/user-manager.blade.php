<div class="space-y-6">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    @if ($canInvite)
        <x-ui.card>
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">Invite user by email</h3>
                <p class="text-xs text-slate-500">Single-use hashed link valid for 72 hours. Accepting verifies the email automatically.</p>
            </x-slot:header>

            <form wire:submit="invite" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-2">
                    <x-ui.input
                        label="Email address"
                        id="inviteEmail"
                        type="email"
                        wire:model="inviteEmail"
                        placeholder="teammate@company.com"
                        required
                        :error="$errors->first('inviteEmail')"
                    />

                    <div>
                        <span class="mb-1.5 block text-xs font-medium text-slate-700">Initial global roles (optional)</span>
                        <div class="flex flex-wrap gap-2">
                            @forelse ($globalRoles as $role)
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-line bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    <input
                                        type="checkbox"
                                        wire:model="inviteRoleIds"
                                        value="{{ $role->id }}"
                                        class="h-3.5 w-3.5 rounded border-line-strong text-brand-600 focus:ring-brand-500"
                                    >
                                    <span>{{ $role->name }}</span>
                                </label>
                            @empty
                                <span class="text-xs text-slate-400">No global roles seeded.</span>
                            @endforelse
                        </div>
                        @error('inviteRoleIds')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <x-ui.button type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="invite">Send invitation</span>
                        <span wire:loading wire:target="invite">Sending...</span>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @endif

    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">Organization Users</h3>
            <p class="text-xs text-slate-500 tabular-nums">{{ $users->total() }} total {{ \Illuminate\Support\Str::plural('account', $users->total()) }}</p>
        </x-slot:header>
        <x-slot:actions>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name or email..."
                class="w-full rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-56"
            >
            <select
                wire:model.live="statusFilter"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                <option value="all">All statuses</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">User</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Global Roles</th>
                        <th class="px-5 py-2.5">Verified</th>
                        <th class="px-5 py-2.5">Last Login (IST)</th>
                        <th class="px-5 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @forelse ($users as $listedUser)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <div class="font-medium text-slate-900">{{ $listedUser->name }}</div>
                                <div class="text-xs text-slate-500">{{ $listedUser->email }}</div>
                            </td>
                            <td class="px-5 py-3">
                                @if ($listedUser->is_active)
                                    <x-ui.badge variant="success" dot>Active</x-ui.badge>
                                @else
                                    <x-ui.badge variant="neutral" dot>Inactive</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($globalRoleMap[$listedUser->id] ?? [] as $roleName)
                                        <x-ui.badge variant="primary">{{ $roleName }}</x-ui.badge>
                                    @empty
                                        <span class="text-xs text-slate-400">None</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs tabular-nums text-slate-600">
                                {{ $listedUser->email_verified_at ? $listedUser->email_verified_at->setTimezone('Asia/Kolkata')->format('d M Y') : 'Unverified' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs tabular-nums text-slate-600">
                                {{ $listedUser->last_login_at ? $listedUser->last_login_at->setTimezone('Asia/Kolkata')->format('d M Y, H:i') : 'Never' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($canManageRoles)
                                        <x-ui.button variant="ghost" size="xs" wire:click="openRoleModal({{ $listedUser->id }})">
                                            Roles
                                        </x-ui.button>
                                    @endif

                                    @if ($canDeactivate && $listedUser->id !== $actorId)
                                        @if ($listedUser->is_active)
                                            <x-ui.button
                                                variant="danger-outline"
                                                size="xs"
                                                wire:click="deactivate({{ $listedUser->id }})"
                                                wire:confirm="Deactivate {{ $listedUser->name }} and immediately sign them out?"
                                            >
                                                Deactivate
                                            </x-ui.button>
                                        @else
                                            <x-ui.button variant="secondary" size="xs" wire:click="reactivate({{ $listedUser->id }})">
                                                Reactivate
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
                                    title="No users found"
                                    description="Try adjusting your search query or status filter."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <x-slot:footer>
                {{ $users->links() }}
            </x-slot:footer>
        @endif
    </x-ui.card>

    @if ($invitations->isNotEmpty())
        <x-ui.card :padded="false">
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">Recent Invitations</h3>
                <p class="text-xs text-slate-500">Latest 20 invitations sent from this workspace.</p>
            </x-slot:header>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5">Email</th>
                            <th class="px-5 py-2.5">Status</th>
                            <th class="px-5 py-2.5">Invited By</th>
                            <th class="px-5 py-2.5">Expires (IST)</th>
                            <th class="px-5 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-white">
                        @foreach ($invitations as $invitation)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3 font-medium text-slate-900">{{ $invitation->email }}</td>
                                <td class="px-5 py-3">
                                    @if ($invitation->isAccepted())
                                        <x-ui.badge variant="success" dot>Accepted</x-ui.badge>
                                    @elseif ($invitation->isRevoked())
                                        <x-ui.badge variant="neutral" dot>Revoked</x-ui.badge>
                                    @elseif ($invitation->isExpired())
                                        <x-ui.badge variant="warning" dot>Expired</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="info" dot>Pending</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $invitation->inviter?->name ?? 'System' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs tabular-nums text-slate-600">{{ $invitation->expires_at->setTimezone('Asia/Kolkata')->format('d M Y, H:i') }}</td>
                                <td class="px-5 py-3 text-right">
                                    @if ($canInvite && $invitation->isUsable())
                                        <x-ui.button
                                            variant="danger-outline"
                                            size="xs"
                                            wire:click="revokeInvitation({{ $invitation->id }})"
                                            wire:confirm="Revoke the invitation for {{ $invitation->email }}?"
                                        >
                                            Revoke
                                        </x-ui.button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif

    @if ($editingUserId !== null)
        <x-ui.modal
            :title="'Global roles — '.$editingUserName"
            description="Global roles apply only to global administrative permissions, never project content."
            closeAction="closeRoleModal"
        >
            <div class="space-y-2">
                @foreach ($globalRoles as $role)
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

            <x-slot:footer>
                <x-ui.button variant="secondary" size="sm" wire:click="closeRoleModal">Cancel</x-ui.button>
                <x-ui.button size="sm" wire:click="saveGlobalRoles" wire:loading.attr="disabled">Save roles</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>

<div class="space-y-6">
    @if ($feedbackMessage)
        <div role="status" class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ $feedbackMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($canInvite)
        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Invite user by email</h2>
            <p class="mt-1 text-xs text-slate-500">
                Single-use hashed invitation link expires in 72 hours. Email is verified upon acceptance.
            </p>

            <form wire:submit="invite" class="mt-4 space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="inviteEmail" class="block text-xs font-medium text-slate-700">Email address</label>
                        <input
                            id="inviteEmail"
                            type="email"
                            wire:model="inviteEmail"
                            required
                            placeholder="teammate@company.com"
                            class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
                        >
                        @error('inviteEmail')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <span class="block text-xs font-medium text-slate-700">Initial global roles (optional)</span>
                        <div class="mt-2 flex flex-wrap gap-3">
                            @forelse ($globalRoles as $role)
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                    <input
                                        type="checkbox"
                                        wire:model="inviteRoleIds"
                                        value="{{ $role->id }}"
                                        class="rounded border-slate-300 text-slate-900 focus:ring-slate-900"
                                    >
                                    <span>{{ $role->name }}</span>
                                </label>
                            @empty
                                <span class="text-xs text-slate-400">No global roles seeded.</span>
                            @endforelse
                        </div>
                        @error('inviteRoleIds')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="invite">Send Invitation</span>
                        <span wire:loading wire:target="invite">Sending...</span>
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section class="rounded-lg border border-slate-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Users</h2>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search name or email..."
                    class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
                >
                <select
                    wire:model.live="statusFilter"
                    class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
                >
                    <option value="all">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Global Roles</th>
                        <th class="px-4 py-3">Verified</th>
                        <th class="px-4 py-3">Last Login</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($users as $listedUser)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $listedUser->name }}</div>
                                <div class="text-xs text-slate-500">{{ $listedUser->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($listedUser->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-200">
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @forelse ($globalRoleMap[$listedUser->id] ?? [] as $roleName)
                                    <span class="mr-1 inline-flex rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                        {{ $roleName }}
                                    </span>
                                @empty
                                    <span class="text-xs text-slate-400">None</span>
                                @endforelse
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ $listedUser->email_verified_at ? $listedUser->email_verified_at->setTimezone('Asia/Kolkata')->format('d M Y') : 'Unverified' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ $listedUser->last_login_at ? $listedUser->last_login_at->setTimezone('Asia/Kolkata')->format('d M Y, H:i') : 'Never' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    @if ($canManageRoles)
                                        <button
                                            type="button"
                                            wire:click="openRoleModal({{ $listedUser->id }})"
                                            class="text-xs font-medium text-slate-700 hover:text-slate-900"
                                        >
                                            Global roles
                                        </button>
                                    @endif

                                    @if ($canDeactivate && $listedUser->id !== $actorId)
                                        @if ($listedUser->is_active)
                                            <button
                                                type="button"
                                                wire:click="deactivate({{ $listedUser->id }})"
                                                wire:confirm="Deactivate {{ $listedUser->name }} and immediately sign them out?"
                                                class="text-xs font-medium text-red-600 hover:text-red-800"
                                            >
                                                Deactivate
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                wire:click="reactivate({{ $listedUser->id }})"
                                                class="text-xs font-medium text-emerald-700 hover:text-emerald-900"
                                            >
                                                Reactivate
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">
                                No users match the current filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 px-4 py-3">
            {{ $users->links() }}
        </div>
    </section>

    @if ($invitations->isNotEmpty())
        <section class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h2 class="text-sm font-semibold text-slate-900">Recent Invitations</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Invited By</th>
                            <th class="px-4 py-3">Expires (IST)</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($invitations as $invitation)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $invitation->email }}</td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($invitation->isAccepted())
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">Accepted</span>
                                    @elseif ($invitation->isRevoked())
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-600 ring-1 ring-inset ring-slate-200">Revoked</span>
                                    @elseif ($invitation->isExpired())
                                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 font-medium text-amber-700 ring-1 ring-inset ring-amber-200">Expired</span>
                                    @else
                                        <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-medium text-blue-700 ring-1 ring-inset ring-blue-200">Pending</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $invitation->inviter?->name ?? 'System' }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $invitation->expires_at->setTimezone('Asia/Kolkata')->format('d M Y, H:i') }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($canInvite && $invitation->isUsable())
                                        <button
                                            type="button"
                                            wire:click="revokeInvitation({{ $invitation->id }})"
                                            wire:confirm="Revoke the invitation for {{ $invitation->email }}?"
                                            class="text-xs font-medium text-red-600 hover:text-red-800"
                                        >
                                            Revoke
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($editingUserId !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-md rounded-lg border border-slate-200 bg-white p-6 shadow-lg">
                <h3 class="text-base font-semibold text-slate-900">Edit global roles — {{ $editingUserName }}</h3>
                <p class="mt-1 text-xs text-slate-500">
                    Global roles apply only to administrative permissions (project roles are assigned inside each project in Phase 2).
                </p>

                <div class="mt-4 space-y-2">
                    @foreach ($globalRoles as $role)
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                wire:model="editingRoleIds"
                                value="{{ $role->id }}"
                                class="rounded border-slate-300 text-slate-900 focus:ring-slate-900"
                            >
                            <span>{{ $role->name }}</span>
                        </label>
                    @endforeach
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button
                        type="button"
                        wire:click="closeRoleModal"
                        class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="saveGlobalRoles"
                        wire:loading.attr="disabled"
                        class="rounded-md bg-slate-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-slate-800"
                    >
                        Save
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

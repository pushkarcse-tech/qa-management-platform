<x-layouts.guest title="Invitation unavailable" subtitle="This link can no longer be used.">
    <div class="space-y-4">
        <x-ui.alert variant="warning">
            This invitation is invalid, expired (links remain valid for 72 hours), revoked, or already accepted.
        </x-ui.alert>

        <p class="text-xs leading-relaxed text-slate-500">
            Ask a workspace administrator to send you a fresh invitation link if you still need access.
        </p>

        <x-ui.button :href="route('login')" class="w-full">
            Go to sign in
        </x-ui.button>
    </div>
</x-layouts.guest>

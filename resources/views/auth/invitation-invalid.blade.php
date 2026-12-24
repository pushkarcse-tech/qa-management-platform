<x-layouts.guest title="Invitation unavailable" subtitle="This invitation link cannot be used.">
    <div class="space-y-4 text-sm text-slate-600">
        <p>
            The invitation link is invalid, has expired (links remain valid for 72 hours), has been revoked, or has already been accepted.
        </p>
        <p>
            Please contact an administrator to request a new invitation.
        </p>
        <div class="pt-2">
            <a href="{{ route('login') }}"
               class="inline-flex w-full justify-center rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Go to sign in
            </a>
        </div>
    </div>
</x-layouts.guest>

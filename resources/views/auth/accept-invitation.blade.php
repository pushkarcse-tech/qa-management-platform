<x-layouts.guest title="Accept your invitation" subtitle="Verify your email and set your account password.">
    <div class="mb-5 rounded-md border border-line bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600">
        <div class="flex items-center justify-between gap-2">
            <span class="text-slate-500">Invited email</span>
            <span class="font-medium text-slate-900">{{ $email }}</span>
        </div>
        <div class="mt-1 flex items-center justify-between gap-2">
            <span class="text-slate-500">Expires</span>
            <span class="tabular-nums text-slate-700">{{ $expiresAt->setTimezone('Asia/Kolkata')->format('d M Y, H:i T') }}</span>
        </div>
    </div>

    @if ($errors->any())
        <x-ui.alert variant="error" class="mb-4">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <form method="POST" action="{{ route('invitations.accept.store', ['token' => $token]) }}" class="space-y-4">
        @csrf

        <x-ui.input
            label="Full name"
            name="name"
            type="text"
            :value="old('name')"
            placeholder="Alex Sharma"
            required
            autofocus
            autocomplete="name"
        />

        <x-ui.input
            label="Password"
            name="password"
            type="password"
            hint="Minimum 12 characters with uppercase, lowercase, and numbers."
            required
            autocomplete="new-password"
        />

        <x-ui.input
            label="Confirm password"
            name="password_confirmation"
            type="password"
            required
            autocomplete="new-password"
        />

        <x-ui.button type="submit" class="w-full">
            Verify email &amp; activate account
        </x-ui.button>
    </form>
</x-layouts.guest>

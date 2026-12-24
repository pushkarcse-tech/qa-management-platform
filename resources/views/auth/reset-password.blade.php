<x-layouts.guest title="Choose a new password" subtitle="Use at least 12 characters with mixed case and numbers.">
    @if ($errors->any())
        <x-ui.alert variant="error" class="mb-4">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-ui.input
            label="Email address"
            name="email"
            type="email"
            :value="old('email', $request->email)"
            required
            autofocus
            autocomplete="email"
        />

        <x-ui.input
            label="New password"
            name="password"
            type="password"
            required
            autocomplete="new-password"
        />

        <x-ui.input
            label="Confirm new password"
            name="password_confirmation"
            type="password"
            required
            autocomplete="new-password"
        />

        <x-ui.button type="submit" class="w-full">
            Update password
        </x-ui.button>
    </form>
</x-layouts.guest>

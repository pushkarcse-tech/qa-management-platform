<x-layouts.guest title="Reset your password" subtitle="We'll send a password reset link if the email is registered.">
    @if (session('status'))
        <x-ui.alert variant="success" class="mb-4">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert variant="error" class="mb-4">{{ $errors->first() }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <x-ui.input
            label="Email address"
            name="email"
            type="email"
            :value="old('email')"
            placeholder="you@company.com"
            required
            autofocus
            autocomplete="email"
        />

        <x-ui.button type="submit" class="w-full">
            Send reset link
        </x-ui.button>
    </form>

    <p class="mt-5 text-center text-xs text-slate-500">
        <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:text-brand-700">Back to sign in</a>
    </p>
</x-layouts.guest>

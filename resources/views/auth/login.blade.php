<x-layouts.guest title="Sign in" subtitle="Use your organization email and password to continue.">
    @if (session('status'))
        <x-ui.alert variant="success" class="mb-4">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert variant="error" class="mb-4">{{ $errors->first() }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <x-ui.input
            label="Email address"
            name="email"
            type="email"
            :value="old('email')"
            placeholder="you@company.com"
            required
            autofocus
            autocomplete="username"
        />

        <div>
            <div class="mb-1 flex items-center justify-between">
                <label for="password" class="block text-xs font-medium text-slate-700">Password</label>
                <a href="{{ route('password.request') }}" class="text-xs font-medium text-brand-600 hover:text-brand-700">
                    Forgot password?
                </a>
            </div>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Enter your password"
                class="block w-full rounded-md border border-line-strong bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 shadow-[0_1px_1px_rgba(15,23,42,0.02)] transition-colors focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
        </div>

        <label class="flex items-center gap-2 text-xs text-slate-600">
            <input type="checkbox" name="remember" class="h-3.5 w-3.5 rounded border-line-strong text-brand-600 focus:ring-brand-500">
            <span>Keep me signed in on this device</span>
        </label>

        <x-ui.button type="submit" class="w-full">
            Sign in
        </x-ui.button>
    </form>
</x-layouts.guest>

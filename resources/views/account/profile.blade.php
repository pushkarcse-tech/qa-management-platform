<x-layouts.app title="Account">
    <div class="max-w-2xl space-y-6">
        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="text-sm font-semibold text-slate-900">Profile information</h2>

            @if ($errors->updateProfileInformation->any())
                <div role="alert" class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                    {{ $errors->updateProfileInformation->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('user-profile-information.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Full name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required
                           class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Email address</label>
                    <input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required
                           class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                </div>

                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    Save profile
                </button>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="text-sm font-semibold text-slate-900">Update password</h2>
            <p class="mt-1 text-xs text-slate-500">Minimum 12 characters with upper/lowercase letters and numbers.</p>

            @if ($errors->updatePassword->any())
                <div role="alert" class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->updatePassword->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('user-password.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-700">Current password</label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                           class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">New password</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                           class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirm new password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                           class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                </div>

                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    Update password
                </button>
            </form>
        </section>
    </div>
</x-layouts.app>

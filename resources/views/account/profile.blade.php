<x-layouts.app title="Account Settings" :breadcrumbs="[['label' => 'Account'], ['label' => 'Settings']]">
    <x-ui.page-header
        title="Account Settings"
        description="Manage your profile information and password."
    />

    <div class="grid max-w-4xl gap-6 lg:grid-cols-2">
        <x-ui.card>
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">Profile information</h3>
                <p class="text-xs text-slate-500">Update your display name and email address.</p>
            </x-slot:header>

            @if ($errors->updateProfileInformation->any())
                <x-ui.alert variant="error" class="mb-4">{{ $errors->updateProfileInformation->first() }}</x-ui.alert>
            @endif

            <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-ui.input
                    label="Full name"
                    name="name"
                    type="text"
                    :value="old('name', auth()->user()->name)"
                    required
                />

                <x-ui.input
                    label="Email address"
                    name="email"
                    type="email"
                    :value="old('email', auth()->user()->email)"
                    required
                />

                <div class="pt-1">
                    <x-ui.button type="submit">Save profile</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h3 class="text-sm font-semibold text-slate-900">Change password</h3>
                <p class="text-xs text-slate-500">Minimum 12 characters with mixed case and numbers.</p>
            </x-slot:header>

            @if ($errors->updatePassword->any())
                <x-ui.alert variant="error" class="mb-4">
                    <ul class="list-disc space-y-0.5 pl-4">
                        @foreach ($errors->updatePassword->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-ui.input
                    label="Current password"
                    name="current_password"
                    type="password"
                    required
                    autocomplete="current-password"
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

                <div class="pt-1">
                    <x-ui.button type="submit">Update password</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>

@php
    $authUser = auth()->user();
    $scopeService = app(\App\Services\Authorization\PermissionScopeService::class);
    $navCanUsers = $authUser?->can('viewAny', \App\Models\User::class) ?? false;
    $navCanRoles = $authUser ? $scopeService->hasGlobalPermission($authUser, \App\Enums\PermissionKey::ROLE_MANAGE) : false;
    $navCanAudit = $authUser ? $scopeService->hasGlobalPermission($authUser, \App\Enums\PermissionKey::AUDIT_VIEW) : false;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Workspace' }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full font-sans text-slate-900 antialiased">
    <div class="min-h-full lg:flex">
        <aside class="border-b border-slate-200 bg-white lg:min-h-screen lg:w-64 lg:shrink-0 lg:border-b-0 lg:border-r">
            <div class="flex h-16 items-center gap-3 border-b border-slate-200 px-5">
                <div class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-slate-900 text-xs font-semibold text-white">
                    QA
                </div>
                <span class="truncate text-sm font-semibold text-slate-900">{{ config('app.name') }}</span>
            </div>

            <nav class="space-y-1 p-3 text-sm" aria-label="Primary navigation">
                <a href="{{ route('home') }}"
                   class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('home') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                    Overview
                </a>
                <a href="{{ route('account.profile') }}"
                   class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('account.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                    Account
                </a>

                @if ($navCanUsers || $navCanRoles || $navCanAudit)
                    <div class="pt-4">
                        <p class="px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
                            Administration
                        </p>
                        @if ($navCanUsers)
                            <a href="{{ route('admin.users.index') }}"
                               class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.users.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                                Users &amp; Invitations
                            </a>
                        @endif
                        @if ($navCanRoles)
                            <a href="{{ route('admin.roles.index') }}"
                               class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.roles.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                                Roles &amp; Permissions
                            </a>
                        @endif
                        @if ($navCanAudit)
                            <a href="{{ route('admin.audit-logs.index') }}"
                               class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.audit-logs.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                                Audit Logs
                            </a>
                        @endif
                    </div>
                @endif
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-6">
                <h1 class="truncate text-base font-semibold text-slate-900">{{ $title ?? 'Overview' }}</h1>

                <div class="flex items-center gap-4">
                    <div class="hidden text-right sm:block">
                        <div class="text-sm font-medium text-slate-900">{{ $authUser?->name }}</div>
                        <div class="text-xs text-slate-500">{{ $authUser?->email }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                            Sign out
                        </button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-6">
                @if (session('status'))
                    <div role="status" class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>

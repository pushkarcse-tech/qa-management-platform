@props([
    'title' => 'Dashboard',
    'breadcrumbs' => [],
])
@php
    $authUser = auth()->user();
    $scopeService = app(\App\Services\Authorization\PermissionScopeService::class);
    $hasProjectsRoute = \Illuminate\Support\Facades\Route::has('projects.index');
    $navCanUsers = $authUser?->can('viewAny', \App\Models\User::class) ?? false;
    $navCanRoles = $authUser ? $scopeService->hasGlobalPermission($authUser, \App\Enums\PermissionKey::ROLE_MANAGE) : false;
    $navCanAudit = $authUser ? $scopeService->hasGlobalPermission($authUser, \App\Enums\PermissionKey::AUDIT_VIEW) : false;

    $navCanApprovals = false;
    $navCanAnalytics = false;
    $navUnreadChat = 0;
    if ($authUser) {
        $chatService = app(\App\Services\Chat\ProjectChatService::class);
        $myActiveProjects = \App\Models\Project::query()
            ->active()
            ->whereHas('members', fn ($q) => $q
                ->where('user_id', $authUser->getKey())
                ->where('status', \App\Models\ProjectMember::STATUS_ACTIVE))
            ->get();

        foreach ($myActiveProjects as $proj) {
            if (! $navCanApprovals && $scopeService->hasActiveProjectPermission($authUser, $proj, \App\Enums\PermissionKey::TICKET_APPROVE)) {
                $navCanApprovals = true;
            }
            if (! $navCanAnalytics && ($scopeService->hasActiveProjectPermission($authUser, $proj, \App\Enums\PermissionKey::DASHBOARD_VIEW)
                || $scopeService->hasActiveProjectPermission($authUser, $proj, \App\Enums\PermissionKey::TEST_EXECUTION_CREATE))) {
                $navCanAnalytics = true;
            }
            $navUnreadChat += $chatService->unreadCountFor($authUser, $proj);
        }
    }

    $initials = '';
    if ($authUser) {
        $parts = preg_split('/\s+/', trim($authUser->name)) ?: [];
        $initials = strtoupper(
            mb_substr($parts[0] ?? 'U', 0, 1).mb_substr($parts[1] ?? '', 0, 1)
        );
    }

    $navItemBase = 'flex items-center gap-2.5 rounded-[6px] border px-2.5 py-1.5 text-[13px] font-semibold transition-all duration-150';
    $navItemActive = 'border-[#1a1a1a] bg-[#1a1a1a] text-white shadow-[2px_2px_0_#cccccc]';
    $navItemIdle = 'border-transparent text-[#242424] hover:border-[#1a1a1a]/30 hover:bg-[#f5f5f5] hover:text-[#1a1a1a]';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="manga-canvas h-full font-sans text-[#1a1a1a] antialiased" x-data="{ sidebarOpen: false }">
    <div class="flex min-h-full">
        {{-- Mobile sidebar backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-on:click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-[#1a1a1a]/50 lg:hidden"
            aria-hidden="true"
        ></div>

        {{-- Left Sidebar --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r-2 border-[#1a1a1a] bg-white transition-transform duration-200 lg:static lg:translate-x-0"
        >
            <div class="manga-screentone flex h-16 shrink-0 items-center justify-between border-b-2 border-[#1a1a1a] px-4">
                <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[6px] border-[1.5px] border-[#1a1a1a] bg-[#1a1a1a] text-white shadow-[2px_2px_0_#cccccc]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m8 2 1.88 1.88" />
                            <path d="M14.12 3.88 16 2" />
                            <path d="M9 7.13v-1a3.003 3.003 0 1 1 6 0v1" />
                            <path d="M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6" />
                            <path d="M12 20v-9" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <span class="manga-display block truncate text-[13px] leading-tight text-[#1a1a1a]">QA Bug Collab</span>
                        <span class="block text-[9px] font-bold uppercase tracking-[0.14em] text-[#525252]">Issue Desk Manual</span>
                    </div>
                </a>
                <button
                    type="button"
                    x-on:click="sidebarOpen = false"
                    class="rounded-[6px] border border-[#1a1a1a] bg-white p-1 text-[#1a1a1a] hover:bg-[#f5f5f5] lg:hidden"
                    aria-label="Close navigation"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18" /><path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Primary navigation">
                <div class="space-y-1">
                    <p class="px-2.5 pb-1 text-[10px] font-bold uppercase tracking-[0.14em] text-[#525252]">
                        01 / Workspace
                    </p>
                    <a
                        href="{{ route('home') }}"
                        class="{{ $navItemBase }} {{ request()->routeIs('home') ? $navItemActive : $navItemIdle }}"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="7" height="9" x="3" y="3" rx="1" />
                            <rect width="7" height="5" x="14" y="3" rx="1" />
                            <rect width="7" height="9" x="14" y="12" rx="1" />
                            <rect width="7" height="5" x="3" y="16" rx="1" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    @if ($hasProjectsRoute)
                        <a
                            href="{{ route('projects.index') }}"
                            class="{{ $navItemBase }} {{ request()->routeIs('projects.index', 'projects.create', 'projects.show', 'projects.settings', 'projects.members', 'projects.attachments', 'projects.releases.*', 'projects.testing.*') ? $navItemActive : $navItemIdle }}"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
                            </svg>
                            <span>Projects</span>
                        </a>
                    @endif

                    @if (\Illuminate\Support\Facades\Route::has('tickets.index'))
                        <a
                            href="{{ route('tickets.index') }}"
                            class="{{ $navItemBase }} {{ request()->routeIs('tickets.*', 'projects.tickets.*') ? $navItemActive : $navItemIdle }}"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 20h9" />
                                <path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z" />
                            </svg>
                            <span>Tickets</span>
                        </a>
                    @endif

                    @if (\Illuminate\Support\Facades\Route::has('test-cases.mine'))
                        <a
                            href="{{ route('test-cases.mine') }}"
                            class="{{ $navItemBase }} {{ request()->routeIs('test-cases.mine', 'projects.test-cases.*') ? $navItemActive : $navItemIdle }}"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 11l3 3L22 4" />
                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                            </svg>
                            <span>My Test Cases</span>
                        </a>
                    @endif

                    @if ($navCanApprovals && \Illuminate\Support\Facades\Route::has('approvals.index'))
                        <a
                            href="{{ route('approvals.index') }}"
                            class="{{ $navItemBase }} {{ request()->routeIs('approvals.*') ? $navItemActive : $navItemIdle }}"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                            <span>Approvals</span>
                        </a>
                    @endif

                    @if (\Illuminate\Support\Facades\Route::has('chat.index'))
                        <a
                            href="{{ route('chat.index') }}"
                            class="justify-between {{ $navItemBase }} {{ request()->routeIs('chat.*', 'projects.chat') ? $navItemActive : $navItemIdle }}"
                        >
                            <span class="flex items-center gap-2.5">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                                </svg>
                                <span>Project Chat</span>
                            </span>
                            @if ($navUnreadChat > 0)
                                <span class="rounded-[4px] border border-[#1a1a1a] bg-red-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white tabular-nums">{{ $navUnreadChat }}</span>
                            @endif
                        </a>
                    @endif

                    @if ($navCanAnalytics && \Illuminate\Support\Facades\Route::has('analytics.index'))
                        <a
                            href="{{ route('analytics.index') }}"
                            class="{{ $navItemBase }} {{ request()->routeIs('analytics.*') ? $navItemActive : $navItemIdle }}"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 3v18h18" />
                                <path d="M18 17V9" />
                                <path d="M13 17V5" />
                                <path d="M8 17v-3" />
                            </svg>
                            <span>Analytics</span>
                        </a>
                    @endif
                </div>

                @if ($navCanUsers || $navCanRoles || $navCanAudit)
                    <div class="space-y-1 border-t-[1.5px] border-dashed border-[#cccccc] pt-4">
                        <p class="px-2.5 pb-1 text-[10px] font-bold uppercase tracking-[0.14em] text-[#525252]">
                            02 / Administration
                        </p>

                        @if ($navCanUsers)
                            <a
                                href="{{ route('admin.users.index') }}"
                                class="{{ $navItemBase }} {{ request()->routeIs('admin.users.*') ? $navItemActive : $navItemIdle }}"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
                                <span>User Management</span>
                            </a>
                        @endif

                        @if ($navCanRoles)
                            <a
                                href="{{ route('admin.roles.index') }}"
                                class="{{ $navItemBase }} {{ request()->routeIs('admin.roles.*') ? $navItemActive : $navItemIdle }}"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                                </svg>
                                <span>Roles &amp; Permissions</span>
                            </a>
                        @endif

                        @if ($navCanAudit)
                            <a
                                href="{{ route('admin.audit-logs.index') }}"
                                class="{{ $navItemBase }} {{ request()->routeIs('admin.audit-logs.*') ? $navItemActive : $navItemIdle }}"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                                    <path d="M3 3v5h5" />
                                    <path d="M12 7v5l4 2" />
                                </svg>
                                <span>Audit Trail</span>
                            </a>
                        @endif
                    </div>
                @endif

                <div class="space-y-1 border-t-[1.5px] border-dashed border-[#cccccc] pt-4">
                    <p class="px-2.5 pb-1 text-[10px] font-bold uppercase tracking-[0.14em] text-[#525252]">
                        03 / Account
                    </p>
                    <a
                        href="{{ route('account.profile') }}"
                        class="{{ $navItemBase }} {{ request()->routeIs('account.*') ? $navItemActive : $navItemIdle }}"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="8" r="4" />
                            <path d="M20 21a8 8 0 0 0-16 0" />
                        </svg>
                        <span>Account Settings</span>
                    </a>
                </div>
            </nav>

            {{-- Sidebar profile footer --}}
            <div class="border-t-2 border-[#1a1a1a] bg-[#f5f5f5] p-3">
                <a href="{{ route('account.profile') }}" class="flex items-center gap-2.5 rounded-[6px] border border-transparent px-2 py-1.5 transition-colors hover:border-[#1a1a1a] hover:bg-white">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[6px] border-[1.5px] border-[#1a1a1a] bg-[#1a1a1a] text-xs font-bold text-white">
                        {{ $initials }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-xs font-bold text-[#1a1a1a]">{{ $authUser?->name }}</div>
                        <div class="truncate font-mono text-[10px] text-[#525252]">{{ $authUser?->email }}</div>
                    </div>
                </a>
            </div>
        </aside>

        {{-- Right pane --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-4 border-b-2 border-[#1a1a1a] bg-white px-4 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        x-on:click="sidebarOpen = true"
                        class="rounded-[6px] border-[1.5px] border-[#1a1a1a] bg-white p-1.5 text-[#1a1a1a] shadow-[2px_2px_0_#1a1a1a] hover:bg-[#f5f5f5] lg:hidden"
                        aria-label="Open navigation"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="4" x2="20" y1="6" y2="6" />
                            <line x1="4" x2="20" y1="12" y2="12" />
                            <line x1="4" x2="20" y1="18" y2="18" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        @if (count($breadcrumbs) > 0)
                            <nav class="mb-0.5 hidden items-center gap-1 font-mono text-[10px] font-semibold uppercase tracking-wider text-[#525252] sm:flex" aria-label="Breadcrumb">
                                @foreach ($breadcrumbs as $crumb)
                                    @if (! $loop->first)
                                        <span class="text-[#a3a3a3]">/</span>
                                    @endif
                                    @if (! empty($crumb['url']))
                                        <a href="{{ $crumb['url'] }}" class="hover:text-[#1a1a1a] hover:underline">{{ $crumb['label'] }}</a>
                                    @else
                                        <span class="text-[#1a1a1a]">{{ $crumb['label'] }}</span>
                                    @endif
                                @endforeach
                            </nav>
                        @endif
                        <h1 class="manga-display truncate text-sm text-[#1a1a1a] sm:text-base">{{ $title }}</h1>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2.5">
                    @isset($headerActions)
                        <div class="flex items-center gap-2">
                            {{ $headerActions }}
                        </div>
                    @endisset

                    @auth
                        <livewire:notifications.notification-bell />
                    @endauth

                    <div class="relative" x-data="{ menuOpen: false }" x-on:keydown.escape.window="menuOpen = false">
                        <button
                            type="button"
                            x-on:click="menuOpen = !menuOpen"
                            class="flex items-center gap-2 rounded-[8px] border-[1.5px] border-[#1a1a1a] bg-white px-2 py-1 text-sm shadow-[2px_2px_0_#1a1a1a] hover:bg-[#f5f5f5]"
                            aria-haspopup="true"
                            :aria-expanded="menuOpen.toString()"
                        >
                            <span class="flex h-6 w-6 items-center justify-center rounded-[4px] bg-[#1a1a1a] text-[10px] font-bold text-white">
                                {{ $initials }}
                            </span>
                            <span class="hidden max-w-[140px] truncate text-xs font-bold text-[#1a1a1a] md:inline">
                                {{ $authUser?->name }}
                            </span>
                            <svg class="h-3.5 w-3.5 text-[#1a1a1a]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>

                        <div
                            x-show="menuOpen"
                            x-cloak
                            x-on:click.outside="menuOpen = false"
                            class="manga-panel absolute right-0 mt-2 w-56 origin-top-right overflow-hidden py-1"
                        >
                            <div class="border-b-2 border-[#1a1a1a] bg-[#f5f5f5] px-3.5 py-2.5">
                                <div class="truncate text-xs font-bold text-[#1a1a1a]">{{ $authUser?->name }}</div>
                                <div class="truncate font-mono text-[10px] text-[#525252]">{{ $authUser?->email }}</div>
                            </div>
                            <a href="{{ route('account.profile') }}" class="block px-3.5 py-2 text-xs font-semibold text-[#1a1a1a] hover:bg-[#f5f5f5]">
                                Account Settings
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full px-3.5 py-2 text-left text-xs font-bold text-red-700 hover:bg-red-50">
                                    Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto w-full max-w-6xl space-y-6">
                    @if (session('status'))
                        <x-ui.alert variant="success">
                            {{ session('status') }}
                        </x-ui.alert>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
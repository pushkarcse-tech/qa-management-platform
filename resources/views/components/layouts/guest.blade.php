@props([
    'title' => 'Sign in',
    'subtitle' => null,
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="manga-canvas h-full font-sans text-[#1a1a1a] antialiased">
    <div class="flex min-h-full flex-col justify-center px-4 py-10 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-[420px]">
            <div class="mb-6 flex flex-col items-center text-center">
                <a href="{{ route('root') }}" class="inline-flex items-center gap-2.5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-[8px] border-2 border-[#1a1a1a] bg-[#1a1a1a] text-white shadow-[3px_3px_0_#cccccc]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m8 2 1.88 1.88" />
                            <path d="M14.12 3.88 16 2" />
                            <path d="M9 7.13v-1a3.003 3.003 0 1 1 6 0v1" />
                            <path d="M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6" />
                            <path d="M12 20v-9" />
                        </svg>
                    </span>
                    <span class="manga-display text-lg text-[#1a1a1a]">{{ config('app.name') }}</span>
                </a>
                <div class="manga-kicker mt-4">QA Field Manual</div>
                <h1 class="manga-display mt-3 text-2xl text-[#1a1a1a]">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-1 text-sm text-[#525252]">{{ $subtitle }}</p>
                @endif
            </div>

            <div class="manga-panel manga-enter p-6 shadow-[6px_6px_0_#1a1a1a]">
                {{ $slot }}
            </div>

            <p class="mt-6 text-center text-xs font-medium uppercase tracking-wider text-[#525252]">
                Internal workspace &middot; Invitation-only access
            </p>
        </div>
    </div>
</body>
</html>
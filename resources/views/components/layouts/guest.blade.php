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
<body class="h-full bg-surface-canvas font-sans text-slate-900 antialiased">
    <div class="flex min-h-full flex-col justify-center px-4 py-10 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-[400px]">
            <div class="mb-6 flex flex-col items-center text-center">
                <a href="{{ route('root') }}" class="inline-flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-white shadow-xs">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m8 2 1.88 1.88" />
                            <path d="M14.12 3.88 16 2" />
                            <path d="M9 7.13v-1a3.003 3.003 0 1 1 6 0v1" />
                            <path d="M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6" />
                            <path d="M12 20v-9" />
                            <path d="M6.53 9C4.6 8.8 3 7.1 3 5" />
                            <path d="M6 13H2" />
                            <path d="M3 21c0-2.1 1.7-3.9 3.8-4" />
                            <path d="M20.97 5c0 2.1-1.6 3.8-3.5 4" />
                            <path d="M22 13h-4" />
                            <path d="M17.2 17c2.1.1 3.8 1.9 3.8 4" />
                        </svg>
                    </span>
                    <span class="text-base font-semibold tracking-tight text-slate-900">{{ config('app.name') }}</span>
                </a>
                <h1 class="mt-5 text-xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
                @endif
            </div>

            <div class="rounded-lg border border-line bg-white p-6 shadow-[0_1px_3px_rgba(15,23,42,0.04)]">
                {{ $slot }}
            </div>

            <p class="mt-6 text-center text-xs text-slate-400">
                Internal workspace &middot; Invitation-only access
            </p>
        </div>
    </div>
</body>
</html>

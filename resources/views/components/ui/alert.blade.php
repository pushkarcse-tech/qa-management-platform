@props([
    'variant' => 'info',
    'title' => null,
])

@php
    $styles = [
        'success' => 'border-emerald-700 bg-emerald-50 text-emerald-950 shadow-[2px_2px_0_#047857]',
        'error' => 'border-red-700 bg-red-50 text-red-950 shadow-[2px_2px_0_#b91c1c]',
        'warning' => 'border-amber-700 bg-amber-50 text-amber-950 shadow-[2px_2px_0_#b45309]',
        'info' => 'border-[#1a1a1a] bg-[#f5f5f5] text-[#1a1a1a] shadow-[2px_2px_0_#1a1a1a]',
    ];

    $role = $variant === 'error' ? 'alert' : 'status';
@endphp

<div role="{{ $role }}" {{ $attributes->merge(['class' => 'flex items-start gap-2.5 rounded-[8px] border-[1.5px] px-3.5 py-2.5 text-sm '.($styles[$variant] ?? $styles['info'])]) }}>
    @if ($variant === 'success')
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" /><path d="m9 12 2 2 4-4" />
        </svg>
    @elseif ($variant === 'error')
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" /><line x1="12" x2="12" y1="8" y2="12" /><line x1="12" x2="12.01" y1="16" y2="16" />
        </svg>
    @elseif ($variant === 'warning')
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" /><path d="M12 9v4" /><path d="M12 17h.01" />
        </svg>
    @else
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#1a1a1a]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" /><path d="M12 16v-4" /><path d="M12 8h.01" />
        </svg>
    @endif
    <div class="min-w-0 flex-1">
        @if ($title)
            <div class="font-bold uppercase tracking-wide text-xs mb-0.5">{{ $title }}</div>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
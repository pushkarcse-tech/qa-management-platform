@props([
    'variant' => 'neutral',
    'dot' => false,
    'mono' => false,
])

@php
    $styles = [
        'neutral' => 'bg-[#f5f5f5] text-[#1a1a1a] border-[#1a1a1a]/30',
        'primary' => 'bg-[#1a1a1a] text-white border-[#1a1a1a]',
        'success' => 'bg-emerald-50 text-emerald-900 border-emerald-700/60',
        'warning' => 'bg-amber-50 text-amber-900 border-amber-700/60',
        'danger' => 'bg-red-50 text-red-900 border-red-700/70',
        'info' => 'bg-white text-[#1a1a1a] border-[#1a1a1a]',
    ];

    $dots = [
        'neutral' => 'bg-[#737373]',
        'primary' => 'bg-white',
        'success' => 'bg-emerald-700',
        'warning' => 'bg-amber-700',
        'danger' => 'bg-red-700',
        'info' => 'bg-[#1a1a1a]',
    ];

    $classes = 'inline-flex items-center gap-1.5 rounded-[4px] border px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider '
        .($styles[$variant] ?? $styles['neutral'])
        .($mono ? ' font-mono normal-case tracking-normal font-semibold' : '');
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dots[$variant] ?? $dots['neutral'] }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
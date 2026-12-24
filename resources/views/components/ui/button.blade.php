@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-[8px] font-semibold tracking-tight transition-all duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1a1a1a] disabled:cursor-not-allowed disabled:opacity-50 whitespace-nowrap';

    $sizes = [
        'xs' => 'px-2.5 py-1 text-xs',
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-3.5 py-2 text-sm',
        'lg' => 'px-4 py-2.5 text-sm',
    ];

    $variants = [
        'primary' => 'border-[1.5px] border-[#1a1a1a] bg-[#1a1a1a] text-white shadow-[2px_2px_0_#1a1a1a] hover:bg-[#242424] hover:-translate-x-[0.5px] hover:-translate-y-[0.5px] hover:shadow-[3px_3px_0_#1a1a1a] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none',
        'secondary' => 'border-[1.5px] border-[#1a1a1a] bg-white text-[#1a1a1a] shadow-[2px_2px_0_#1a1a1a] hover:bg-[#f5f5f5] hover:-translate-x-[0.5px] hover:-translate-y-[0.5px] hover:shadow-[3px_3px_0_#1a1a1a] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none',
        'danger' => 'border-[1.5px] border-[#1a1a1a] bg-red-600 text-white shadow-[2px_2px_0_#1a1a1a] hover:bg-red-700 focus-visible:outline-red-600',
        'danger-outline' => 'border-[1.5px] border-red-700 bg-white text-red-700 shadow-[2px_2px_0_#b91c1c] hover:bg-red-50 focus-visible:outline-red-600',
        'ghost' => 'border border-transparent text-[#242424] hover:border-[#d6d6d6] hover:bg-[#f5f5f5] hover:text-[#1a1a1a]',
    ];

    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
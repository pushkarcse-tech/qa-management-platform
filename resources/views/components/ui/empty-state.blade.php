@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    @isset($icon)
        <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-[8px] border-[1.5px] border-[#1a1a1a] bg-[#f5f5f5] text-[#1a1a1a] shadow-[2px_2px_0_#1a1a1a]">
            {{ $icon }}
        </div>
    @else
        <div class="manga-kicker manga-kicker-light mb-3">Panel Empty</div>
    @endisset
    <h3 class="manga-display text-base text-[#1a1a1a]">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-xs text-[#525252]">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>
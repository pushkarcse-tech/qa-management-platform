@props([
    'label',
    'value',
    'meta' => null,
    'accent' => false,
])

<div {{ $attributes->merge(['class' => 'manga-panel-sm manga-panel-lift px-4 py-3.5 '.($accent ? 'bg-[#1a1a1a] text-white' : 'bg-white text-[#1a1a1a]')]) }}>
    <dt class="text-[11px] font-bold uppercase tracking-wider {{ $accent ? 'text-[#cccccc]' : 'text-[#525252]' }}">{{ $label }}</dt>
    <dd class="manga-display mt-1.5 text-2xl tabular-nums {{ $accent ? 'text-white' : 'text-[#1a1a1a]' }}">{{ $value }}</dd>
    @if ($meta)
        <p class="mt-1 text-xs {{ $accent ? 'text-[#d6d6d6]' : 'text-[#525252]' }}">{{ $meta }}</p>
    @endif
</div>
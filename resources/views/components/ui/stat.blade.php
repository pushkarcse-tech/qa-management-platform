@props([
    'label',
    'value',
    'meta' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-line bg-white px-4 py-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]']) }}>
    <dt class="text-xs font-medium text-slate-500">{{ $label }}</dt>
    <dd class="mt-1 text-xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ $value }}</dd>
    @if ($meta)
        <p class="mt-0.5 text-xs text-slate-500">{{ $meta }}</p>
    @endif
</div>

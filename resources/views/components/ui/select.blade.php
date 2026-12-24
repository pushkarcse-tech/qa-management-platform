@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'hint' => null,
    'error' => null,
])

@php
    $selectId = $id ?? $name;
    $errorMessage = $error ?? ($name && $errors->has($name) ? $errors->first($name) : null);
@endphp

<div>
    @if ($label)
        <label for="{{ $selectId }}" class="mb-1 block text-xs font-medium text-slate-700">
            {{ $label }}
        </label>
    @endif

    <select
        @if ($selectId) id="{{ $selectId }}" @endif
        @if ($name) name="{{ $name }}" @endif
        {{ $attributes->merge([
            'class' => 'block w-full rounded-md border bg-white px-3 py-2 text-sm text-slate-900 shadow-[0_1px_1px_rgba(15,23,42,0.02)] transition-colors focus:outline-none focus:ring-2 '
                .($errorMessage
                    ? 'border-red-300 focus:border-red-500 focus:ring-red-500/20'
                    : 'border-line-strong focus:border-brand-500 focus:ring-brand-500/20'),
        ]) }}
    >
        {{ $slot }}
    </select>

    @if ($hint && ! $errorMessage)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @if ($errorMessage)
        <p class="mt-1 text-xs font-medium text-red-600">{{ $errorMessage }}</p>
    @endif
</div>

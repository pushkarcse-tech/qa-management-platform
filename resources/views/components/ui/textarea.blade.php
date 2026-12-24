@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'rows' => 3,
    'hint' => null,
    'error' => null,
])

@php
    $textareaId = $id ?? $name;
    $errorMessage = $error ?? ($name && $errors->has($name) ? $errors->first($name) : null);
@endphp

<div>
    @if ($label)
        <label for="{{ $textareaId }}" class="mb-1 block text-xs font-bold uppercase tracking-wide text-[#1a1a1a]">
            {{ $label }}
        </label>
    @endif

    <textarea
        rows="{{ $rows }}"
        @if ($textareaId) id="{{ $textareaId }}" @endif
        @if ($name) name="{{ $name }}" @endif
        {{ $attributes->merge([
            'class' => 'block w-full rounded-[8px] border-[1.5px] bg-white px-3 py-2 text-sm text-[#1a1a1a] placeholder:text-[#737373] transition-colors focus:outline-none focus:shadow-[2px_2px_0_#1a1a1a] '
                .($errorMessage
                    ? 'border-red-700 focus:border-red-700'
                    : 'border-[#1a1a1a] focus:border-[#1a1a1a]'),
        ]) }}
    >{{ $slot }}</textarea>

    @if ($hint && ! $errorMessage)
        <p class="mt-1 text-xs text-[#525252]">{{ $hint }}</p>
    @endif

    @if ($errorMessage)
        <p class="mt-1 text-xs font-semibold text-red-700">{{ $errorMessage }}</p>
    @endif
</div>
@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    @isset($icon)
        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-lg border border-line bg-slate-50 text-slate-400">
            {{ $icon }}
        </div>
    @endisset
    <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-xs text-slate-500">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>

@props([
    'padded' => true,
])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-lg border border-line bg-white shadow-[0_1px_2px_rgba(15,23,42,0.03)]']) }}>
    @if (isset($header) || isset($actions))
        <div class="flex flex-col gap-3 border-b border-line px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                {{ $header ?? '' }}
            </div>
            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $padded ? 'p-5' : '' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-line bg-slate-50/70 px-5 py-3">
            {{ $footer }}
        </div>
    @endisset
</section>

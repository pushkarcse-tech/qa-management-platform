@props([
    'padded' => true,
])

<section {{ $attributes->merge(['class' => 'manga-panel overflow-hidden']) }}>
    @if (isset($header) || isset($actions))
        <div class="manga-screentone flex flex-col gap-3 border-b-2 border-[#1a1a1a] px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                {{ $header ?? '' }}
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $padded ? 'p-5' : '' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t-2 border-[#1a1a1a] bg-[#f5f5f5] px-5 py-3">
            {{ $footer }}
        </div>
    @endisset
</section>
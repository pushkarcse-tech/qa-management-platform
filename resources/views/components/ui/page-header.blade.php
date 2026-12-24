@props([
    'title',
    'description' => null,
])

<div class="manga-speed-strip manga-enter flex flex-col gap-3 rounded-[8px] border-2 border-[#1a1a1a] bg-white px-5 py-4 shadow-[4px_4px_0_#1a1a1a] sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0">
        <h2 class="manga-display text-lg text-[#1a1a1a] sm:text-xl">{{ $title }}</h2>
        @if ($description)
            <p class="mt-0.5 text-xs font-medium text-[#525252] sm:text-sm">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
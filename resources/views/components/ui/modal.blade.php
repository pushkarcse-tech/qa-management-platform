@props([
    'title',
    'description' => null,
    'maxWidth' => 'max-w-md',
    'closeAction' => null,
])

<div class="fixed inset-0 z-50 flex items-center justify-center bg-[#1a1a1a]/55 p-4 backdrop-blur-[1px]" role="dialog" aria-modal="true" aria-label="{{ $title }}">
    <div class="manga-panel manga-enter w-full {{ $maxWidth }} overflow-hidden shadow-[6px_6px_0_#1a1a1a]">
        <div class="manga-screentone flex items-start justify-between gap-4 border-b-2 border-[#1a1a1a] px-5 py-4">
            <div>
                <h3 class="manga-display text-base text-[#1a1a1a]">{{ $title }}</h3>
                @if ($description)
                    <p class="mt-0.5 text-xs text-[#525252]">{{ $description }}</p>
                @endif
            </div>
            @if ($closeAction)
                <button
                    type="button"
                    wire:click="{{ $closeAction }}"
                    class="rounded-[6px] border border-[#1a1a1a] bg-white p-1 text-[#1a1a1a] hover:bg-[#f5f5f5]"
                    aria-label="Close dialog"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18" /><path d="m6 6 12 12" />
                    </svg>
                </button>
            @endif
        </div>

        <div class="px-5 py-4">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex items-center justify-end gap-2 border-t-2 border-[#1a1a1a] bg-[#f5f5f5] px-5 py-3">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
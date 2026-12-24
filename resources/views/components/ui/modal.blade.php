@props([
    'title',
    'description' => null,
    'maxWidth' => 'max-w-md',
    'closeAction' => null,
])

<div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/35 p-4 backdrop-blur-[1px]" role="dialog" aria-modal="true" aria-label="{{ $title }}">
    <div class="w-full {{ $maxWidth }} overflow-hidden rounded-lg border border-line bg-white shadow-xl">
        <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
                @if ($description)
                    <p class="mt-0.5 text-xs text-slate-500">{{ $description }}</p>
                @endif
            </div>
            @if ($closeAction)
                <button
                    type="button"
                    wire:click="{{ $closeAction }}"
                    class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    aria-label="Close dialog"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            @endif
        </div>

        <div class="px-5 py-4">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex items-center justify-end gap-2 border-t border-line bg-slate-50/70 px-5 py-3">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>

<div class="{{ $compact ? 'space-y-3' : 'space-y-4' }}">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    <div class="{{ $compact ? 'rounded-md border border-line bg-slate-50/60 p-3' : 'rounded-lg border border-line bg-white shadow-[0_1px_2px_rgba(15,23,42,0.03)]' }}">
        <div class="{{ $compact ? 'mb-2 flex items-center justify-between gap-2' : 'flex flex-col gap-2 border-b border-line px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between' }}">
            <div>
                <h4 class="{{ $compact ? 'text-xs font-semibold text-slate-800' : 'text-sm font-semibold text-slate-900' }}">
                    {{ $heading }}
                </h4>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    {{ $attachments->count() }} / {{ $rules['max_files'] }} files · max {{ $rules['max_mb'] }} MB each · private storage
                </p>
            </div>
        </div>

        <div class="{{ $compact ? 'space-y-2' : 'divide-y divide-line' }}">
            @forelse ($attachments as $attachment)
                <div class="{{ $compact ? 'flex flex-wrap items-center justify-between gap-2 rounded border border-line bg-white px-2.5 py-2 text-xs' : 'flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-xs hover:bg-slate-50/60' }}">
                    <div class="flex min-w-0 items-center gap-2.5">
                        @if ($attachment->isImage())
                            <a href="{{ route('attachments.preview', $attachment) }}" target="_blank" rel="noopener noreferrer" class="shrink-0">
                                <img
                                    src="{{ route('attachments.preview', $attachment) }}"
                                    alt="{{ $attachment->original_filename }}"
                                    class="h-9 w-9 rounded border border-line object-cover"
                                    loading="lazy"
                                >
                            </a>
                        @else
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded border border-line bg-slate-100 font-mono text-[10px] font-semibold uppercase text-slate-600">
                                {{ $attachment->extension }}
                            </span>
                        @endif

                        <div class="min-w-0">
                            <div class="truncate font-medium text-slate-900">{{ $attachment->original_filename }}</div>
                            <div class="text-[11px] tabular-nums text-slate-500">
                                {{ $attachment->humanSize() }} · {{ $attachment->uploader?->name ?? 'User' }} · {{ $attachment->created_at?->setTimezone($project->timezone)->format('d M Y, H:i') }}
                                @if ($attachment->extension === 'zip')
                                    <span class="ml-1 text-amber-700">(download only)</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5">
                        @can('preview', $attachment)
                            <x-ui.button variant="ghost" size="xs" :href="route('attachments.preview', $attachment)" target="_blank" rel="noopener noreferrer">
                                Preview
                            </x-ui.button>
                        @endcan
                        @can('download', $attachment)
                            <x-ui.button variant="secondary" size="xs" :href="route('attachments.download', $attachment)">
                                Download
                            </x-ui.button>
                        @endcan
                        @can('archive', $attachment)
                            <x-ui.button
                                variant="danger-outline"
                                size="xs"
                                wire:click="archiveAttachment({{ $attachment->id }})"
                                wire:confirm="Archive {{ $attachment->original_filename }}? It will remain retained in audit history."
                            >
                                Archive
                            </x-ui.button>
                        @endcan
                    </div>
                </div>
            @empty
                <div class="{{ $compact ? 'py-2 text-center text-[11px] text-slate-400' : 'px-5 py-6 text-center text-xs text-slate-500' }}">
                    No attachments uploaded yet.
                </div>
            @endforelse
        </div>

        @if ($canUpload && $attachments->count() < $rules['max_files'])
            <form wire:submit="uploadFiles" class="{{ $compact ? 'mt-2 border-t border-line pt-2' : 'border-t border-line bg-slate-50/70 px-5 py-3.5' }}">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input
                        type="file"
                        wire:model="uploads"
                        multiple
                        class="block min-w-0 flex-1 text-xs text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100"
                    >
                    <x-ui.button type="submit" size="xs" wire:loading.attr="disabled" wire:target="uploads,uploadFiles">
                        <span wire:loading.remove wire:target="uploads,uploadFiles">Upload</span>
                        <span wire:loading wire:target="uploads">Preparing...</span>
                        <span wire:loading wire:target="uploadFiles">Uploading...</span>
                    </x-ui.button>
                </div>
                <p class="mt-1.5 text-[11px] text-slate-400">
                    Allowed: {{ implode(', ', $rules['extensions']) }}. Executables, HTML, SVG, scripts, and Office macros are blocked.
                </p>
            </form>
        @endif
    </div>
</div>
@props([
    'label' => null,
    'model' => '',
    'initial' => '',
    'placeholder' => 'Write formatted details...',
    'error' => null,
    'hint' => null,
    'minHeight' => '110px',
])

<div class="space-y-1">
    @if ($label)
        <label class="block text-xs font-bold uppercase tracking-wide text-[#1a1a1a]">{{ $label }}</label>
    @endif

    <div
        wire:ignore
        x-data="window.qaRichTextEditor(@js($initial), @js($model), @js($placeholder))"
        class="overflow-hidden rounded-[8px] border-[1.5px] {{ $error ? 'border-red-700' : 'border-[#1a1a1a]' }} bg-white focus-within:shadow-[2px_2px_0_#1a1a1a]"
    >
        <div class="manga-screentone flex flex-wrap items-center gap-0.5 border-b-[1.5px] border-[#1a1a1a] px-2 py-1.5" role="toolbar" aria-label="Formatting toolbar">
            @foreach ([
                ['cmd' => 'bold', 'name' => 'bold', 'label' => 'B', 'title' => 'Bold (Ctrl/Cmd+B)', 'cls' => 'font-bold'],
                ['cmd' => 'italic', 'name' => 'italic', 'label' => 'I', 'title' => 'Italic (Ctrl/Cmd+I)', 'cls' => 'italic'],
                ['cmd' => 'underline', 'name' => 'underline', 'label' => 'U', 'title' => 'Underline (Ctrl/Cmd+U)', 'cls' => 'underline'],
                ['cmd' => 'strike', 'name' => 'strike', 'label' => 'S', 'title' => 'Strikethrough', 'cls' => 'line-through'],
            ] as $btn)
                <button
                    type="button"
                    x-on:click="toggle('{{ $btn['cmd'] }}')"
                    :class="isActive('{{ $btn['name'] }}') ? 'bg-brand-100 text-brand-700' : 'text-slate-600 hover:bg-slate-200/70'"
                    title="{{ $btn['title'] }}"
                    class="rounded px-2 py-1 text-xs {{ $btn['cls'] }}"
                >{{ $btn['label'] }}</button>
            @endforeach

            <span class="mx-1 h-4 w-px bg-line"></span>

            <button type="button" x-on:click="toggle('h2')" :class="isActive('heading', { level: 2 }) ? 'bg-brand-100 text-brand-700' : 'text-slate-600 hover:bg-slate-200/70'" title="Heading 2" class="rounded px-1.5 py-1 text-[11px] font-semibold">H2</button>
            <button type="button" x-on:click="toggle('h3')" :class="isActive('heading', { level: 3 }) ? 'bg-brand-100 text-brand-700' : 'text-slate-600 hover:bg-slate-200/70'" title="Heading 3" class="rounded px-1.5 py-1 text-[11px] font-semibold">H3</button>

            <span class="mx-1 h-4 w-px bg-line"></span>

            <button type="button" x-on:click="toggle('bulletList')" :class="isActive('bulletList') ? 'bg-brand-100 text-brand-700' : 'text-slate-600 hover:bg-slate-200/70'" title="Bullet list" class="rounded px-1.5 py-1 text-[11px]">• List</button>
            <button type="button" x-on:click="toggle('orderedList')" :class="isActive('orderedList') ? 'bg-brand-100 text-brand-700' : 'text-slate-600 hover:bg-slate-200/70'" title="Ordered list" class="rounded px-1.5 py-1 text-[11px]">1. List</button>
            <button type="button" x-on:click="toggle('blockquote')" :class="isActive('blockquote') ? 'bg-brand-100 text-brand-700' : 'text-slate-600 hover:bg-slate-200/70'" title="Blockquote" class="rounded px-1.5 py-1 text-[11px]">“ Quote</button>

            <span class="mx-1 h-4 w-px bg-line"></span>

            <button type="button" x-on:click="toggle('code')" :class="isActive('code') ? 'bg-brand-100 text-brand-700' : 'text-slate-600 hover:bg-slate-200/70'" title="Inline code" class="rounded px-1.5 py-1 font-mono text-[11px]">&lt;/&gt;</button>
            <button type="button" x-on:click="toggle('codeBlock')" :class="isActive('codeBlock') ? 'bg-brand-100 text-brand-700' : 'text-slate-600 hover:bg-slate-200/70'" title="Code block" class="rounded px-1.5 py-1 font-mono text-[11px]">Pre</button>
            <button type="button" x-on:click="toggle('link')" :class="isActive('link') ? 'bg-brand-100 text-brand-700' : 'text-slate-600 hover:bg-slate-200/70'" title="Add / edit link" class="rounded px-1.5 py-1 text-[11px] underline">Link</button>
        </div>

        <div x-ref="editor" style="min-height: {{ $minHeight }};"></div>
    </div>

    @if ($hint && ! $error)
        <p class="text-[11px] text-slate-500">{{ $hint }}</p>
    @endif

    @if ($error)
        <p class="text-xs font-medium text-red-600">{{ $error }}</p>
    @endif
</div>
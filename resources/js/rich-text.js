import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import Link from '@tiptap/extension-link';

window.qaRichTextEditor = function qaRichTextEditor(initialValue, wireProp, placeholder = '') {
    return {
        editor: null,
        html: initialValue ?? '',

        init() {
            const mountEl = this.$refs.editor;
            if (!mountEl) return;

            this.editor = new Editor({
                element: mountEl,
                extensions: [
                    StarterKit.configure({
                        heading: { levels: [2, 3, 4] },
                    }),
                    Underline,
                    Link.configure({
                        openOnClick: false,
                        autolink: true,
                        HTMLAttributes: {
                            rel: 'noopener noreferrer',
                            target: '_blank',
                        },
                        validate: (href) => /^(https?:|mailto:|\/)/i.test(href),
                    }),
                ],
                content: this.html || '',
                editorProps: {
                    attributes: {
                        class: 'qa-prose min-h-[110px] px-3 py-2.5 text-sm text-slate-800 focus:outline-none',
                        'data-placeholder': placeholder,
                    },
                },
                onUpdate: ({ editor }) => {
                    const out = editor.isEmpty ? '' : editor.getHTML();
                    this.html = out;
                    if (this.$wire && wireProp) {
                        this.$wire.set(wireProp, out, false);
                    }
                },
            });

            this.$watch('$wire.' + wireProp, (value) => {
                if (!this.editor) return;
                const next = value ?? '';
                if (next === '' && !this.editor.isEmpty) {
                    this.editor.commands.clearContent(false);
                    this.html = '';
                }
            });
        },

        toggle(cmd) {
            if (!this.editor) return;
            const c = this.editor.chain().focus();
            switch (cmd) {
                case 'bold': c.toggleBold().run(); break;
                case 'italic': c.toggleItalic().run(); break;
                case 'underline': c.toggleUnderline().run(); break;
                case 'strike': c.toggleStrike().run(); break;
                case 'h2': c.toggleHeading({ level: 2 }).run(); break;
                case 'h3': c.toggleHeading({ level: 3 }).run(); break;
                case 'bulletList': c.toggleBulletList().run(); break;
                case 'orderedList': c.toggleOrderedList().run(); break;
                case 'blockquote': c.toggleBlockquote().run(); break;
                case 'code': c.toggleCode().run(); break;
                case 'codeBlock': c.toggleCodeBlock().run(); break;
                case 'link': {
                    const prev = this.editor.getAttributes('link').href || '';
                    const url = window.prompt('Enter URL (http://, https://, or mailto:):', prev);
                    if (url === null) return;
                    if (url.trim() === '') {
                        c.extendMarkRange('link').unsetLink().run();
                        return;
                    }
                    const trimmed = url.trim();
                    if (!/^(https?:\/\/|mailto:|\/)/i.test(trimmed)) {
                        window.alert('Only http://, https://, mailto:, or relative URLs are allowed.');
                        return;
                    }
                    c.extendMarkRange('link').setLink({ href: trimmed }).run();
                    break;
                }
            }
        },

        isActive(name, attrs = {}) {
            return this.editor ? this.editor.isActive(name, attrs) : false;
        },

        destroy() {
            if (this.editor) {
                this.editor.destroy();
                this.editor = null;
            }
        },
    };
};
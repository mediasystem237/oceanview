import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import Underline from '@tiptap/extension-underline';
import TextAlign from '@tiptap/extension-text-align';
import Placeholder from '@tiptap/extension-placeholder';

export default function richTextEditor(initialHtml = '', placeholder = '') {
    // `editor` lives in a closure, never on `this` — Alpine proxies reactive
    // object properties, and a proxied Editor's ProseMirror state throws
    // "RangeError: Applying a mismatched transaction" on the first command.
    let editor;

    return {
        tick: 0,

        init() {
            const field = this.$refs.field;
            field.value = initialHtml;

            editor = new Editor({
                element: this.$refs.editor,
                extensions: [
                    StarterKit.configure({ link: false }),
                    Link.configure({ openOnClick: false, autolink: true }),
                    Underline,
                    TextAlign.configure({ types: ['paragraph', 'heading'] }),
                    Placeholder.configure({ placeholder }),
                ],
                content: initialHtml,
                editorProps: {
                    attributes: {
                        class: 'prose max-w-none focus:outline-none min-h-[160px] p-3',
                    },
                },
                onUpdate: ({ editor }) => {
                    // One-way sync: editor -> hidden field. Never bind the
                    // field back to the editor (x-model / $watch calling
                    // setContent()) or the two fight over the DOM.
                    field.value = editor.getHTML();
                    field.dispatchEvent(new Event('input'));
                    this.tick++;
                },
                onSelectionUpdate: () => {
                    this.tick++;
                },
            });
        },

        destroy() {
            editor?.destroy();
        },

        isActive(name, attrs = {}) {
            this.tick;

            return editor?.isActive(name, attrs) ?? false;
        },

        run(fn) {
            fn(editor.chain().focus());
        },

        setLink() {
            const previousUrl = editor.getAttributes('link').href ?? '';
            const url = window.prompt('URL du lien', previousUrl);

            if (url === null) {
                return;
            }

            if (url === '') {
                editor.chain().focus().extendMarkRange('link').unsetLink().run();

                return;
            }

            editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
        },
    };
}

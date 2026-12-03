import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import Underline from '@tiptap/extension-underline';
import Image from '@tiptap/extension-image';

export default function richEditor(config) {
    let editor = null;

    return {
        content: config.initialContent || '',
        updatedAt: Date.now(),

        init() {
            editor = new Editor({
                element: this.$refs.editor,
                extensions: [
                    StarterKit.configure({
                        heading: { levels: [2, 3, 4] },
                    }),
                    Underline,
                    Link.configure({
                        openOnClick: false,
                        HTMLAttributes: {
                            rel: 'noopener noreferrer',
                        },
                    }),
                    Image.configure({
                        inline: false,
                    }),
                ],
                content: this.content,
                editorProps: {
                    attributes: {
                        class: 'prose prose-zinc max-w-none min-h-[260px] px-4 py-3 text-sm focus:outline-none',
                    },
                },
                onUpdate: ({ editor: instance }) => {
                    this.content = instance.getHTML();
                    this.updatedAt = Date.now();
                },
                onSelectionUpdate: () => {
                    this.updatedAt = Date.now();
                },
            });
        },

        destroy() {
            if (editor) {
                editor.destroy();
                editor = null;
            }
        },

        isActive(name, attrs = {}) {
            void this.updatedAt;
            return editor ? editor.isActive(name, attrs) : false;
        },

        toggleHeading(level) {
            editor?.chain().focus().toggleHeading({ level }).run();
        },

        toggleBold() {
            editor?.chain().focus().toggleBold().run();
        },

        toggleItalic() {
            editor?.chain().focus().toggleItalic().run();
        },

        toggleUnderline() {
            editor?.chain().focus().toggleUnderline().run();
        },

        toggleBulletList() {
            editor?.chain().focus().toggleBulletList().run();
        },

        toggleOrderedList() {
            editor?.chain().focus().toggleOrderedList().run();
        },

        toggleBlockquote() {
            editor?.chain().focus().toggleBlockquote().run();
        },

        setLink() {
            const previousUrl = editor?.getAttributes('link').href || '';
            const url = window.prompt('Enter URL (https://...)', previousUrl);
            if (url === null) {
                return;
            }
            if (url.trim() === '') {
                editor?.chain().focus().extendMarkRange('link').unsetLink().run();
                return;
            }
            editor
                ?.chain()
                .focus()
                .extendMarkRange('link')
                .setLink({ href: url.trim(), target: '_blank', rel: 'noopener noreferrer' })
                .run();
        },

        insertImage(item) {
            if (!item || !item.url) {
                return;
            }
            editor
                ?.chain()
                .focus()
                .setImage({
                    src: item.url,
                    alt: item.alt_text || item.title || '',
                })
                .run();
        },
    };
}

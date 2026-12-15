// Rich text editor for posts and events (TipTap). Keeps a hidden <input> in
// step, uploads pictures dropped or pasted in, and keeps a backup of unsaved
// writing in this browser so a closed tab doesn't lose it.
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Placeholder from '@tiptap/extension-placeholder';
import Youtube from '@tiptap/extension-youtube';

export default ({ field, uploadUrl, backupKey = null, placeholder = 'Write something…' }) => {
    let editor = null;

    return {
        active: {},
        uploading: 0,
        backup: null,
        linkOpen: false,
        linkUrl: '',
        words: 0,

        init() {
            const input = document.getElementById(field);
            const self = this;
            editor = new Editor({
                element: this.$refs.editor,
                extensions: [
                    StarterKit.configure({
                        heading: { levels: [2, 3, 4] },
                        link: { openOnClick: false, autolink: true, defaultProtocol: 'https' },
                    }),
                    Image.configure({ inline: false }),
                    Placeholder.configure({ placeholder }),
                    Youtube.configure({ nocookie: true, width: 640, height: 360 }),
                ],
                content: input.value,
                editorProps: {
                    attributes: { class: 'prose prose-ink max-w-none min-h-[22rem] px-5 py-4 focus:outline-none' },
                    handleDrop: (view, event) => self.dropFiles(event.dataTransfer?.files, event),
                    handlePaste: (view, event) => self.dropFiles(event.clipboardData?.files, event),
                },
                onUpdate: ({ editor }) => {
                    input.value = editor.isEmpty ? '' : editor.getHTML();
                    self.refresh();
                    if (backupKey) localStorage.setItem(backupKey, JSON.stringify({ html: input.value, at: Date.now() }));
                },
                onSelectionUpdate: () => self.refresh(),
                onTransaction: () => self.refresh(),
            });
            this.refresh();

            if (backupKey) {
                const saved = JSON.parse(localStorage.getItem(backupKey) || 'null');
                if (saved && saved.html && saved.html !== input.value) this.backup = saved;
                input.form?.addEventListener('submit', () => localStorage.removeItem(backupKey));
            }
        },

        destroy() {
            editor?.destroy();
        },

        refresh() {
            if (!editor) return;
            const is = (n, a) => editor.isActive(n, a);
            this.active = {
                bold: is('bold'), italic: is('italic'), underline: is('underline'), strike: is('strike'),
                h2: is('heading', { level: 2 }), h3: is('heading', { level: 3 }), h4: is('heading', { level: 4 }),
                bullet: is('bulletList'), ordered: is('orderedList'), quote: is('blockquote'),
                code: is('codeBlock'), link: is('link'),
            };
            this.words = editor.getText().trim().split(/\s+/).filter(Boolean).length;
        },

        cmd(name, ...args) {
            editor.chain().focus()[name](...args).run();
        },

        heading(level) {
            editor.chain().focus().toggleHeading({ level }).run();
        },

        openLink() {
            this.linkUrl = editor.getAttributes('link').href || '';
            this.linkOpen = true;
            this.$nextTick(() => this.$refs.linkInput?.focus());
        },

        applyLink() {
            const url = this.linkUrl.trim();
            const chain = editor.chain().focus().extendMarkRange('link');
            url ? chain.setLink({ href: url }).run() : chain.unsetLink().run();
            this.linkOpen = false;
        },

        addVideo() {
            const url = prompt('Paste a YouTube link');
            if (url) editor.chain().focus().setYoutubeVideo({ src: url }).run();
        },

        pickImage() {
            this.$refs.imageInput.click();
        },

        async imagePicked(event) {
            await this.upload([...event.target.files]);
            event.target.value = '';
        },

        dropFiles(files, event) {
            const images = [...(files || [])].filter((f) => f.type.startsWith('image/'));
            if (!images.length) return false;
            event.preventDefault();
            this.upload(images);
            return true;
        },

        async upload(files) {
            for (const file of files) {
                this.uploading++;
                const body = new FormData();
                body.append('image', file);
                try {
                    const res = await fetch(uploadUrl, {
                        method: 'POST',
                        body,
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Upload failed');
                    editor.chain().focus().setImage({ src: data.url, alt: file.name.replace(/\.[^.]+$/, '') }).run();
                } catch (e) {
                    alert(`Couldn't add that picture: ${e.message}`);
                } finally {
                    this.uploading--;
                }
            }
        },

        restoreBackup() {
            editor.commands.setContent(this.backup.html);
            document.getElementById(field).value = this.backup.html;
            this.backup = null;
            this.refresh();
        },

        discardBackup() {
            localStorage.removeItem(backupKey);
            this.backup = null;
        },
    };
};

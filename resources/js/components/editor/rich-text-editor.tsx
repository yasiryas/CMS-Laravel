import { EditorContent, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import Underline from '@tiptap/extension-underline';
import { useEffect, useState } from 'react';

type MediaItem = { id: number; url: string; name: string; mime_type: string };

type Props = {
    value: Record<string, unknown> | null;
    onChange: (value: Record<string, unknown>) => void;
    media?: MediaItem[];
};

function Button({ active, onClick, label }: { active?: boolean; onClick: () => void; label: string }) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={`rounded-md border px-2 py-1 text-xs font-medium ${active ? 'bg-primary text-primary-foreground' : 'bg-background hover:bg-muted'}`}
        >
            {label}
        </button>
    );
}

export default function RichTextEditor({ value, onChange, media = [] }: Props) {
    const [pickerOpen, setPickerOpen] = useState(false);
    const editor = useEditor({
        extensions: [
            StarterKit,
            Underline,
            Image.configure({ inline: false, allowBase64: true }),
            Link.configure({ openOnClick: false }),
            Placeholder.configure({ placeholder: 'Tulis konten...' }),
        ],
        content: value ?? { type: 'doc', content: [{ type: 'paragraph' }] },
        onUpdate: ({ editor }) => onChange(editor.getJSON() as Record<string, unknown>),
        editorProps: {
            attributes: {
                class: 'min-h-64 px-3 py-2 text-sm outline-none prose prose-sm max-w-none',
            },
        },
    });

    useEffect(() => {
        if (!editor || !value) return;
        const current = JSON.stringify(editor.getJSON());
        const next = JSON.stringify(value);
        if (current !== next) editor.commands.setContent(value);
    }, [editor, value]);

    if (!editor) return null;

    function setLink() {
        const previous = editor?.getAttributes('link').href as string | undefined;
        const url = window.prompt('URL', previous ?? 'https://');
        if (url === null) return;
        if (url === '') {
            editor?.chain().focus().extendMarkRange('link').unsetLink().run();
            return;
        }
        editor?.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
    }

    const images = media.filter((item) => item.mime_type.startsWith('image/'));

    function insertImage(item: MediaItem) {
        editor?.chain().focus().setImage({ src: item.url, alt: item.name }).run();
        setPickerOpen(false);
    }

    return (
        <div className="rounded-md border">
            <div className="flex flex-wrap gap-2 border-b bg-muted/30 p-2">
                <Button label="P" active={editor.isActive('paragraph')} onClick={() => editor.chain().focus().setParagraph().run()} />
                <Button label="H2" active={editor.isActive('heading', { level: 2 })} onClick={() => editor.chain().focus().toggleHeading({ level: 2 }).run()} />
                <Button label="H3" active={editor.isActive('heading', { level: 3 })} onClick={() => editor.chain().focus().toggleHeading({ level: 3 }).run()} />
                <Button label="Bold" active={editor.isActive('bold')} onClick={() => editor.chain().focus().toggleBold().run()} />
                <Button label="Italic" active={editor.isActive('italic')} onClick={() => editor.chain().focus().toggleItalic().run()} />
                <Button label="Underline" active={editor.isActive('underline')} onClick={() => editor.chain().focus().toggleUnderline().run()} />
                <Button label="Bullet" active={editor.isActive('bulletList')} onClick={() => editor.chain().focus().toggleBulletList().run()} />
                <Button label="Number" active={editor.isActive('orderedList')} onClick={() => editor.chain().focus().toggleOrderedList().run()} />
                <Button label="Quote" active={editor.isActive('blockquote')} onClick={() => editor.chain().focus().toggleBlockquote().run()} />
                <Button label="Code" active={editor.isActive('codeBlock')} onClick={() => editor.chain().focus().toggleCodeBlock().run()} />
                <Button label="Link" active={editor.isActive('link')} onClick={setLink} />
                <Button label="Gambar" active={pickerOpen} onClick={() => setPickerOpen((open) => !open)} />
                <Button label="HR" onClick={() => editor.chain().focus().setHorizontalRule().run()} />
                <Button label="Undo" onClick={() => editor.chain().focus().undo().run()} />
                <Button label="Redo" onClick={() => editor.chain().focus().redo().run()} />
            </div>

            {pickerOpen ? (
                <div className="border-b bg-muted/20 p-3">
                    {images.length === 0 ? (
                        <p className="text-sm text-muted-foreground">Belum ada gambar di library. Unggah lewat menu Media.</p>
                    ) : (
                        <div className="grid max-h-48 grid-cols-4 gap-2 overflow-auto sm:grid-cols-6">
                            {images.map((item) => (
                                <button key={item.id} type="button" onClick={() => insertImage(item)} className="overflow-hidden rounded-md border bg-background hover:ring-2 hover:ring-ring" title={item.name}>
                                    <img src={item.url} alt={item.name} className="h-16 w-full object-cover" />
                                </button>
                            ))}
                        </div>
                    )}
                </div>
            ) : null}

            <EditorContent editor={editor} />
        </div>
    );
}

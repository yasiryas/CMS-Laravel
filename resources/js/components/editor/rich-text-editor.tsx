import { EditorContent, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import Underline from '@tiptap/extension-underline';
import TextAlign from '@tiptap/extension-text-align';
import Highlight from '@tiptap/extension-highlight';
import { TextStyle } from '@tiptap/extension-text-style';
import Color from '@tiptap/extension-color';
import {
    AlignCenter,
    AlignLeft,
    AlignRight,
    Bold,
    Code,
    Eraser,
    Heading2,
    Heading3,
    Highlighter,
    ImagePlus,
    Italic,
    Link2,
    List,
    ListOrdered,
    Maximize2,
    Minimize2,
    Minus,
    Pilcrow,
    Quote,
    Redo2,
    Strikethrough,
    Underline as UnderlineIcon,
    Undo2,
    Unlink,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';

type MediaItem = { id: number; url: string; name: string; mime_type: string };

type Props = {
    value: Record<string, unknown> | null;
    onChange: (value: Record<string, unknown>) => void;
    media?: MediaItem[];
    mediaLoading?: boolean;
    mediaHasMore?: boolean;
    mediaSearch?: string;
    onLoadMore?: () => void;
    onSearch?: (query: string) => void;
};

function ToolBtn({
    active,
    onClick,
    title,
    children,
    disabled,
}: {
    active?: boolean;
    onClick: () => void;
    title: string;
    children: ReactNode;
    disabled?: boolean;
}) {
    return (
        <button
            type="button"
            title={title}
            aria-label={title}
            aria-pressed={active}
            disabled={disabled}
            onMouseDown={(e) => e.preventDefault()}
            onClick={onClick}
            className={`inline-flex h-8 w-8 items-center justify-center rounded-md border text-sm transition-colors disabled:opacity-40 ${
                active ? 'border-primary bg-primary text-primary-foreground' : 'border-transparent bg-transparent text-foreground hover:border-border hover:bg-muted'
            }`}
        >
            {children}
        </button>
    );
}

function Sep() {
    return <span className="mx-0.5 h-6 w-px self-center bg-border" aria-hidden="true" />;
}

export default function RichTextEditor({ value, onChange, media = [] }: Props) {
    const [pickerOpen, setPickerOpen] = useState(false);
    const [linkOpen, setLinkOpen] = useState(false);
    const [linkUrl, setLinkUrl] = useState('');
    const [fullscreen, setFullscreen] = useState(false);
    const linkInputRef = useRef<HTMLInputElement>(null);

    const editor = useEditor({
        extensions: [
            StarterKit.configure({ heading: { levels: [1, 2, 3, 4] } }),
            Underline,
            TextStyle,
            Color,
            Highlight.configure({ multicolor: true }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
            Image.configure({ inline: false, allowBase64: false }),
            Link.configure({ openOnClick: false, autolink: true, linkOnPaste: true, HTMLAttributes: { rel: 'noopener noreferrer nofollow' } }),
            Placeholder.configure({ placeholder: 'Tulis konten di sini...' }),
        ],
        content: value ?? { type: 'doc', content: [{ type: 'paragraph' }] },
        onUpdate: ({ editor }) => onChange(editor.getJSON() as Record<string, unknown>),
        editorProps: {
            attributes: {
                class: 'min-h-[260px] px-4 py-3 text-sm leading-relaxed outline-none prose prose-sm max-w-none prose-headings:font-semibold prose-a:text-primary prose-img:rounded-md prose-blockquote:border-l-primary/40',
            },
        },
    });

    useEffect(() => {
        if (!editor || !value) return;
        const current = JSON.stringify(editor.getJSON());
        const next = JSON.stringify(value);
        if (current !== next) editor.commands.setContent(value);
    }, [editor, value]);

    useEffect(() => {
        if (linkOpen) linkInputRef.current?.focus();
    }, [linkOpen]);

    useEffect(() => {
        if (!fullscreen) return;
        const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape') setFullscreen(false); };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [fullscreen]);

    if (!editor) return null;

    function openLink() {
        const previous = (editor?.getAttributes('link').href as string | undefined) ?? '';
        setLinkUrl(previous || 'https://');
        setPickerOpen(false);
        setLinkOpen((v) => !v);
    }

    function applyLink() {
        const url = linkUrl.trim();
        if (!url) {
            editor?.chain().focus().extendMarkRange('link').unsetLink().run();
        } else {
            editor?.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
        }
        setLinkOpen(false);
    }

    function insertImageUrl() {
        const url = window.prompt('URL gambar (https://...)');
        if (!url) return;
        editor?.chain().focus().setImage({ src: url.trim() }).run();
    }

    const images = media.filter((item) => item.mime_type.startsWith('image/'));

    function insertImage(item: MediaItem) {
        editor?.chain().focus().setImage({ src: item.url, alt: item.name }).run();
        setPickerOpen(false);
    }

    const charCount = editor.storage.characterCount?.characters?.() ?? editor.getText().length;
    const wordCount = editor.getText().trim() ? editor.getText().trim().split(/\s+/).length : 0;

    return (
        <div className={`rounded-lg border bg-background ${fullscreen ? 'fixed inset-4 z-50 flex flex-col shadow-2xl' : ''}`}>
            <div className="flex flex-wrap items-center gap-1 border-b bg-muted/30 p-2">
                <ToolBtn title="Paragraf" active={editor.isActive('paragraph')} onClick={() => editor.chain().focus().setParagraph().run()}><Pilcrow className="size-4" /></ToolBtn>
                <ToolBtn title="Heading 2" active={editor.isActive('heading', { level: 2 })} onClick={() => editor.chain().focus().toggleHeading({ level: 2 }).run()}><Heading2 className="size-4" /></ToolBtn>
                <ToolBtn title="Heading 3" active={editor.isActive('heading', { level: 3 })} onClick={() => editor.chain().focus().toggleHeading({ level: 3 }).run()}><Heading3 className="size-4" /></ToolBtn>
                <Sep />
                <ToolBtn title="Tebal" active={editor.isActive('bold')} onClick={() => editor.chain().focus().toggleBold().run()}><Bold className="size-4" /></ToolBtn>
                <ToolBtn title="Miring" active={editor.isActive('italic')} onClick={() => editor.chain().focus().toggleItalic().run()}><Italic className="size-4" /></ToolBtn>
                <ToolBtn title="Garis bawah" active={editor.isActive('underline')} onClick={() => editor.chain().focus().toggleUnderline().run()}><UnderlineIcon className="size-4" /></ToolBtn>
                <ToolBtn title="Coret" active={editor.isActive('strike')} onClick={() => editor.chain().focus().toggleStrike().run()}><Strikethrough className="size-4" /></ToolBtn>
                <ToolBtn title="Highlight" active={editor.isActive('highlight')} onClick={() => editor.chain().focus().toggleHighlight().run()}><Highlighter className="size-4" /></ToolBtn>
                <label className="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-md border border-transparent hover:border-border hover:bg-muted" title="Warna teks">
                    <span className="sr-only">Warna teks</span>
                    <span className="size-4 rounded-full border" style={{ backgroundColor: (editor.getAttributes('textStyle').color as string) || '#111827' }} />
                    <input
                        type="color"
                        className="sr-only"
                        value={(editor.getAttributes('textStyle').color as string) || '#111827'}
                        onChange={(e) => editor.chain().focus().setColor(e.target.value).run()}
                        aria-label="Warna teks"
                    />
                </label>
                <Sep />
                <ToolBtn title="Rata kiri" active={editor.isActive({ textAlign: 'left' })} onClick={() => editor.chain().focus().setTextAlign('left').run()}><AlignLeft className="size-4" /></ToolBtn>
                <ToolBtn title="Rata tengah" active={editor.isActive({ textAlign: 'center' })} onClick={() => editor.chain().focus().setTextAlign('center').run()}><AlignCenter className="size-4" /></ToolBtn>
                <ToolBtn title="Rata kanan" active={editor.isActive({ textAlign: 'right' })} onClick={() => editor.chain().focus().setTextAlign('right').run()}><AlignRight className="size-4" /></ToolBtn>
                <Sep />
                <ToolBtn title="Daftar" active={editor.isActive('bulletList')} onClick={() => editor.chain().focus().toggleBulletList().run()}><List className="size-4" /></ToolBtn>
                <ToolBtn title="Daftar nomor" active={editor.isActive('orderedList')} onClick={() => editor.chain().focus().toggleOrderedList().run()}><ListOrdered className="size-4" /></ToolBtn>
                <ToolBtn title="Kutipan" active={editor.isActive('blockquote')} onClick={() => editor.chain().focus().toggleBlockquote().run()}><Quote className="size-4" /></ToolBtn>
                <ToolBtn title="Kode blok" active={editor.isActive('codeBlock')} onClick={() => editor.chain().focus().toggleCodeBlock().run()}><Code className="size-4" /></ToolBtn>
                <ToolBtn title="Garis" onClick={() => editor.chain().focus().setHorizontalRule().run()}><Minus className="size-4" /></ToolBtn>
                <Sep />
                <ToolBtn title="Tautan" active={editor.isActive('link') || linkOpen} onClick={openLink}><Link2 className="size-4" /></ToolBtn>
                <ToolBtn title="Hapus tautan" disabled={!editor.isActive('link')} onClick={() => editor.chain().focus().unsetLink().run()}><Unlink className="size-4" /></ToolBtn>
                <ToolBtn title="Gambar dari media" active={pickerOpen} onClick={() => { setLinkOpen(false); setPickerOpen((o) => !o); }}><ImagePlus className="size-4" /></ToolBtn>
                <button type="button" onMouseDown={(e) => e.preventDefault()} onClick={insertImageUrl} className="h-8 rounded-md px-2 text-xs font-medium text-muted-foreground hover:bg-muted hover:text-foreground" title="Sisip gambar dari URL">URL gambar</button>
                <Sep />
                <ToolBtn title="Bersihkan format" onClick={() => editor.chain().focus().unsetAllMarks().clearNodes().run()}><Eraser className="size-4" /></ToolBtn>
                <ToolBtn title="Urungkan" onClick={() => editor.chain().focus().undo().run()}><Undo2 className="size-4" /></ToolBtn>
                <ToolBtn title="Ulangi" onClick={() => editor.chain().focus().redo().run()}><Redo2 className="size-4" /></ToolBtn>
                <div className="ml-auto">
                    <ToolBtn title={fullscreen ? 'Keluar layar penuh' : 'Layar penuh'} active={fullscreen} onClick={() => setFullscreen((v) => !v)}>
                        {fullscreen ? <Minimize2 className="size-4" /> : <Maximize2 className="size-4" />}
                    </ToolBtn>
                </div>
            </div>

            {linkOpen ? (
                <div className="flex flex-wrap items-end gap-2 border-b bg-muted/20 p-3">
                    <div className="min-w-[220px] flex-1">
                        <label htmlFor="rte-link-url" className="mb-1 block text-xs font-medium text-muted-foreground">URL tautan</label>
                        <input
                            ref={linkInputRef}
                            id="rte-link-url"
                            type="url"
                            value={linkUrl}
                            onChange={(e) => setLinkUrl(e.target.value)}
                            onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); applyLink(); } if (e.key === 'Escape') setLinkOpen(false); }}
                            placeholder="https://..."
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm outline-none focus:ring-2 focus:ring-primary/20"
                        />
                    </div>
                    <button type="button" onClick={applyLink} className="h-9 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground">Terapkan</button>
                    <button type="button" onClick={() => { setLinkUrl(''); editor.chain().focus().unsetLink().run(); setLinkOpen(false); }} className="h-9 rounded-md border px-3 text-sm">Hapus</button>
                </div>
            ) : null}

            {pickerOpen ? (
                <div className="border-b bg-muted/20 p-3">
                    <div className="mb-2 flex items-center justify-between gap-2">
                        <p className="text-xs font-medium text-muted-foreground">Pilih gambar dari Media</p>
                        <button type="button" onClick={insertImageUrl} className="text-xs text-primary underline underline-offset-2">atau pakai URL</button>
                    </div>
                    <div className="mb-2">
                        <input
                            type="text"
                            placeholder="Cari gambar..."
                            value={mediaSearch || ''}
                            onChange={(e) => onSearch?.(e.target.value)}
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm outline-none focus:ring-2 focus:ring-primary/20"
                            aria-label="Cari gambar"
                        />
                    </div>
                    {images.length === 0 ? (
                        <p className="text-sm text-muted-foreground">Belum ada gambar di library. Unggah lewat menu Media.</p>
                    ) : (
                        <div className="space-y-2">
                            <div className="grid max-h-52 grid-cols-3 gap-2 overflow-auto sm:grid-cols-6">
                                {images.map((item) => (
                                    <button key={item.id} type="button" onClick={() => insertImage(item)} className="group overflow-hidden rounded-md border bg-background hover:ring-2 hover:ring-primary/40" title={item.name}>
                                        <img src={item.url} alt={item.name} className="h-20 w-full object-cover transition-transform group-hover:scale-[1.02]" loading="lazy" />
                                        <span className="block truncate px-1 py-1 text-[10px] text-muted-foreground">{item.name}</span>
                                    </button>
                                ))}
                            </div>
                            {mediaHasMore && (
                                <button
                                    type="button"
                                    onClick={onLoadMore}
                                    disabled={mediaLoading}
                                    className="w-full min-h-11 rounded-md border bg-background px-3 text-sm font-medium hover:bg-muted disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {mediaLoading ? 'Memuat...' : 'Muat lebih banyak'}
                                </button>
                            )}
                        </div>
                    )}
                </div>
            ) : null}

            <div className={fullscreen ? 'min-h-0 flex-1 overflow-auto' : ''}>
                <EditorContent editor={editor} />
            </div>

            <div className="flex items-center justify-between gap-2 border-t bg-muted/20 px-3 py-1.5 text-[11px] text-muted-foreground">
                <span>{wordCount} kata · {charCount} karakter</span>
                <span>{fullscreen ? 'Esc untuk keluar' : 'WYSIWYG'}</span>
            </div>
        </div>
    );
}

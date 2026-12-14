import { useState } from 'react';
import RichTextEditor from '@/components/editor/rich-text-editor';

type SectionType =
    | 'text'
    | 'image'
    | 'button'
    | 'columns'
    | 'cta'
    | 'list'
    | 'quote'
    | 'gallery'
    | 'stats'
    | 'video'
    | 'home_hero'
    | 'home_stats'
    | 'home_services'
    | 'home_doctors'
    | 'home_registration'
    | 'home_posts'
    | 'home_testimonials'
    | 'home_cta';

type BuilderSection = {
    id: string;
    type: SectionType;
    data: Record<string, unknown>;
};

type BuilderLayout = {
    type: 'section-builder';
    version: 1;
    sections: BuilderSection[];
};

type MediaItem = { id: number; url: string; name: string; mime_type: string };

type Props = {
    value: Record<string, unknown> | null;
    isHomepage: boolean;
    title: string;
    excerpt: string;
    media: MediaItem[];
    onChange: (value: Record<string, unknown>) => void;
};

const commonBlocks: { type: SectionType; label: string }[] = [
    { type: 'text', label: 'Teks dan judul' },
    { type: 'image', label: 'Gambar' },
    { type: 'button', label: 'Tombol tautan' },
    { type: 'columns', label: 'Kolom' },
    { type: 'cta', label: 'Banner ajakan' },
    { type: 'list', label: 'Daftar atau langkah' },
    { type: 'quote', label: 'Kutipan' },
    { type: 'gallery', label: 'Galeri' },
    { type: 'stats', label: 'Statistik' },
    { type: 'video', label: 'Video' },
];

const homepageBlocks: { type: SectionType; label: string }[] = [
    { type: 'home_hero', label: 'Banner dan pencarian dokter' },
    { type: 'home_stats', label: 'Layanan darurat dan statistik' },
    { type: 'home_services', label: 'Layanan medis' },
    { type: 'home_doctors', label: 'Tim dokter' },
    { type: 'home_registration', label: 'Alur pendaftaran' },
    { type: 'home_posts', label: 'Artikel terbaru' },
    { type: 'home_testimonials', label: 'Testimoni pasien' },
    { type: 'home_cta', label: 'Kontak dan pendaftaran' },
];

const homeSectionTypes = homepageBlocks.map((block) => block.type);

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function isSectionType(value: unknown): value is SectionType {
    return [...commonBlocks, ...homepageBlocks].some((block) => block.type === value);
}

function createId(): string {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    return `section-${Date.now()}-${Math.floor(Math.random() * 1000000)}`;
}

function createSection(type: SectionType): BuilderSection {
    const data: Record<string, unknown> = {
        text: { document: { type: 'doc', content: [{ type: 'paragraph' }] } },
        image: { src: '', alt: '', caption: '' },
        button: { label: '', url: '' },
        columns: { columns: [{ title: '', text: '' }, { title: '', text: '' }] },
        cta: { title: '', text: '', button_label: '', button_url: '' },
        list: { title: '', variant: 'bullets', items: [''] },
        quote: { quote: '', attribution: '', role: '' },
        gallery: { images: [] },
        stats: { title: '', items: [] },
        video: { url: '', title: '' },
        home_hero: {},
        home_stats: {},
        home_services: {},
        home_doctors: {},
        home_registration: {},
        home_posts: {},
        home_testimonials: {},
        home_cta: {},
    }[type];

    return { id: createId(), type, data };
}

function defaultHomepage(): BuilderLayout {
    return {
        type: 'section-builder',
        version: 1,
        sections: homepageBlocks.map((block) => ({
            ...createSection(block.type),
            id: block.type,
        })),
    };
}

function normalizeContent(value: Record<string, unknown> | null, isHomepage: boolean): BuilderLayout {
    if (value === null) {
        return isHomepage ? defaultHomepage() : { type: 'section-builder', version: 1, sections: [] };
    }

    if (value.type === 'section-builder') {
        if (value.version !== 1 || !Array.isArray(value.sections)) {
            throw new Error('Versi layout konten tidak didukung. Muat ulang halaman atau hubungi administrator.');
        }

        const sections = value.sections.map((candidate): BuilderSection => {
            if (!isRecord(candidate)
                || typeof candidate.id !== 'string'
                || !isSectionType(candidate.type)
                || (!isRecord(candidate.data) && !(Array.isArray(candidate.data) && candidate.data.length === 0))
                || (!isHomepage && homeSectionTypes.includes(candidate.type))) {
                throw new Error('Layout berisi blok yang tidak dikenali. Konten tidak diubah.');
            }

            return {
                id: candidate.id,
                type: candidate.type,
                data: isRecord(candidate.data) ? candidate.data : {},
            };
        });

        return { type: 'section-builder', version: 1, sections };
    }

    if (value.type !== 'doc' || !Array.isArray(value.content)) {
        throw new Error('Format konten tidak dikenali. Konten tidak diubah.');
    }

    const legacySections = value.content.map((candidate, index): BuilderSection => {
        if (!isRecord(candidate) || typeof candidate.type !== 'string') {
            throw new Error('Dokumen lama memiliki blok yang tidak valid. Konten tidak diubah.');
        }

        if (candidate.type === 'image') {
            const attributes = isRecord(candidate.attrs) ? candidate.attrs : {};

            return {
                id: `legacy-${index}`,
                type: 'image',
                data: {
                    src: typeof attributes.src === 'string' ? attributes.src : '',
                    alt: typeof attributes.alt === 'string' ? attributes.alt : '',
                    caption: typeof attributes.title === 'string' ? attributes.title : '',
                },
            };
        }

        return {
            id: `legacy-${index}`,
            type: 'text',
            data: { document: { type: 'doc', content: [candidate] } },
        };
    });

    if (!isHomepage) {
        return { type: 'section-builder', version: 1, sections: legacySections };
    }

    const layout = defaultHomepage();
    layout.sections.splice(1, 0, ...legacySections);

    return layout;
}

export function toLegacyDocument(value: Record<string, unknown> | null): Record<string, unknown> | null {
    if (!isRecord(value) || value.type !== 'section-builder' || !Array.isArray(value.sections)) {
        return value;
    }

    const nodes: unknown[] = [];

    for (const candidate of value.sections) {
        if (!isRecord(candidate) || !isSectionType(candidate.type) || !isRecord(candidate.data)) {
            return null;
        }

        if (candidate.type === 'text') {
            const document = candidate.data.document;
            if (!isRecord(document) || !Array.isArray(document.content)) {
                return null;
            }
            nodes.push(...document.content);
            continue;
        }

        if (candidate.type === 'image') {
            nodes.push({
                type: 'image',
                attrs: {
                    src: candidate.data.src,
                    alt: candidate.data.alt,
                    title: candidate.data.caption,
                },
            });
            continue;
        }

        return null;
    }

    return { type: 'doc', content: nodes };
}

function textFromDocument(value: unknown): string {
    if (Array.isArray(value)) {
        return value.map(textFromDocument).join('');
    }

    if (!isRecord(value)) {
        return '';
    }

    const ownText = typeof value.text === 'string' ? value.text : '';
    const nestedText = Array.isArray(value.content) ? textFromDocument(value.content) : '';

    return `${ownText}${nestedText}`;
}

function sectionLabel(type: SectionType): string {
    return [...commonBlocks, ...homepageBlocks].find((block) => block.type === type)?.label ?? 'Blok';
}

function sectionHeading(section: BuilderSection, title: string): string {
    const data = section.data;
    const heading = typeof data.heading === 'string' ? data.heading : '';

    if (heading !== '') {
        return heading;
    }

    if (section.type === 'text') {
        return textFromDocument(data.document) || 'Teks dan judul';
    }
    if (section.type === 'image') {
        return typeof data.alt === 'string' && data.alt !== '' ? data.alt : 'Gambar';
    }
    if (section.type === 'button') {
        return typeof data.label === 'string' && data.label !== '' ? data.label : 'Tombol tautan';
    }
    if (section.type === 'cta') {
        return typeof data.title === 'string' && data.title !== '' ? data.title : 'Banner ajakan';
    }
    if (section.type === 'list') {
        return typeof data.title === 'string' && data.title !== '' ? data.title : 'Daftar atau langkah';
    }
    if (section.type === 'quote') {
        return typeof data.quote === 'string' && data.quote !== '' ? data.quote : 'Kutipan';
    }
    if (section.type === 'stats') {
        return typeof data.title === 'string' && data.title !== '' ? data.title : 'Statistik';
    }
    if (section.type === 'video') {
        return typeof data.title === 'string' && data.title !== '' ? data.title : 'Video';
    }
    if (section.type === 'home_hero') {
        return title || 'Banner beranda';
    }

    return sectionLabel(section.type);
}

function FormField({ id, label, value, onChange, multiline = false }: {
    id: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    multiline?: boolean;
}) {
    return (
        <div className="space-y-1.5">
            <label htmlFor={id} className="block text-sm font-medium text-foreground">{label}</label>
            {multiline ? (
                <textarea
                    id={id}
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    className="min-h-24 w-full rounded-md border bg-background px-3 py-2 text-sm text-foreground"
                />
            ) : (
                <input
                    id={id}
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    className="h-11 w-full rounded-md border bg-background px-3 text-sm text-foreground"
                />
            )}
        </div>
    );
}

export default function SectionBuilder({ value, isHomepage, title, excerpt, media, onChange }: Props) {
    const [layout, setLayout] = useState(() => normalizeContent(value, isHomepage));
    const [selectedId, setSelectedId] = useState(layout.sections[0]?.id ?? null);
    const [previewWidth, setPreviewWidth] = useState<'wide' | 'tablet' | 'mobile'>('wide');
    const [draggingId, setDraggingId] = useState<string | null>(null);
    const [announcement, setAnnouncement] = useState('');
    const selected = layout.sections.find((section) => section.id === selectedId) ?? null;
    const imageMedia = media.filter((item) => item.mime_type.startsWith('image/'));

    function commit(next: BuilderLayout) {
        setLayout(next);
        onChange(next);
    }

    function addSection(type: SectionType) {
        if (homeSectionTypes.includes(type) && layout.sections.some((section) => section.type === type)) {
            return;
        }

        const section = createSection(type);
        commit({ ...layout, sections: [...layout.sections, section] });
        setSelectedId(section.id);
        setAnnouncement(`${sectionLabel(type)} ditambahkan.`);
    }

    function updateData(patch: Record<string, unknown>) {
        if (!selected) {
            return;
        }

        commit({
            ...layout,
            sections: layout.sections.map((section) => section.id === selected.id
                ? { ...section, data: { ...section.data, ...patch } }
                : section),
        });
    }

    function reorder(sourceId: string, targetId: string) {
        if (sourceId === targetId) {
            return;
        }

        const sourceIndex = layout.sections.findIndex((section) => section.id === sourceId);
        const targetIndex = layout.sections.findIndex((section) => section.id === targetId);
        if (sourceIndex < 0 || targetIndex < 0) {
            return;
        }

        const sections = [...layout.sections];
        const [moved] = sections.splice(sourceIndex, 1);
        const insertIndex = targetIndex - (sourceIndex < targetIndex ? 1 : 0);
        sections.splice(insertIndex, 0, moved);
        commit({ ...layout, sections });
        setAnnouncement(`${sectionLabel(moved.type)} dipindahkan ke posisi ${insertIndex + 1}.`);
    }

    function moveBy(index: number, direction: -1 | 1) {
        const targetIndex = index + direction;
        if (targetIndex < 0 || targetIndex >= layout.sections.length) {
            return;
        }

        const sections = [...layout.sections];
        [sections[index], sections[targetIndex]] = [sections[targetIndex], sections[index]];
        commit({ ...layout, sections });
        setAnnouncement(`${sectionLabel(sections[targetIndex].type)} dipindahkan ke posisi ${targetIndex + 1}.`);
    }

    function removeSection(id: string) {
        const removed = layout.sections.find((section) => section.id === id);
        const sections = layout.sections.filter((section) => section.id !== id);
        commit({ ...layout, sections });
        setSelectedId(sections[0]?.id ?? null);
        if (removed) {
            setAnnouncement(`${sectionLabel(removed.type)} dihapus.`);
        }
    }

    function previewDescription(section: BuilderSection): string {
        const data = section.data;
        if (section.type === 'home_hero') {
            return excerpt || 'Banner beranda dengan pencarian dokter.';
        }
        if (section.type === 'text') {
            return textFromDocument(data.document) || 'Teks baru';
        }
        if (section.type === 'image') {
            return typeof data.alt === 'string' && data.alt !== '' ? data.alt : 'Pilih gambar untuk section ini.';
        }
        if (section.type === 'columns') {
            const columns = Array.isArray(data.columns) ? data.columns.length : 2;
            return `${columns} kolom`;
        }
        if (section.type === 'video') {
            return typeof data.url === 'string' && data.url !== '' ? data.url : 'Tambahkan tautan YouTube atau Vimeo.';
        }

        return sectionLabel(section.type);
    }

    function mediaSelector(id: string, currentUrl: string, onSelect: (url: string) => void) {
        return imageMedia.length > 0 ? (
            <div className="space-y-1.5">
                <label htmlFor={id} className="block text-sm font-medium text-foreground">Pilih dari Media</label>
                <select
                    id={id}
                    value={imageMedia.some((item) => item.url === currentUrl) ? currentUrl : ''}
                    onChange={(event) => onSelect(event.target.value)}
                    className="h-11 w-full rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">Pilih gambar</option>
                    {imageMedia.map((item) => <option key={item.id} value={item.url}>{item.name}</option>)}
                </select>
            </div>
        ) : <p className="text-sm text-muted-foreground">Belum ada gambar. Unggah lewat menu Media.</p>;
    }

    function renderSettings() {
        if (!selected) {
            return <p className="text-sm text-muted-foreground">Pilih section untuk mengatur isinya.</p>;
        }

        const data = selected.data;
        const idPrefix = `section-${selected.id}`;
        const stringValue = (key: string) => typeof data[key] === 'string' ? data[key] as string : '';

        if (selected.type === 'text') {
            const document = isRecord(data.document) ? data.document : { type: 'doc', content: [{ type: 'paragraph' }] };
            return <RichTextEditor value={document} onChange={(next) => updateData({ document: next })} media={media} />;
        }

        if (selected.type === 'image') {
            return (
                <div className="space-y-4">
                    <FormField id={`${idPrefix}-src`} label="URL gambar" value={stringValue('src')} onChange={(src) => updateData({ src })} />
                    {mediaSelector(`${idPrefix}-media`, stringValue('src'), (src) => updateData({ src }))}
                    <FormField id={`${idPrefix}-alt`} label="Teks alternatif" value={stringValue('alt')} onChange={(alt) => updateData({ alt })} />
                    <FormField id={`${idPrefix}-caption`} label="Keterangan" value={stringValue('caption')} onChange={(caption) => updateData({ caption })} />
                </div>
            );
        }

        if (selected.type === 'button') {
            return (
                <div className="space-y-4">
                    <FormField id={`${idPrefix}-label`} label="Teks tombol" value={stringValue('label')} onChange={(label) => updateData({ label })} />
                    <FormField id={`${idPrefix}-url`} label="Tautan tujuan" value={stringValue('url')} onChange={(url) => updateData({ url })} />
                </div>
            );
        }

        if (selected.type === 'columns') {
            const columns = Array.isArray(data.columns) ? data.columns.filter(isRecord) : [];
            return (
                <div className="space-y-4">
                    {columns.map((column, index) => (
                        <fieldset key={index} className="space-y-3 rounded-md border p-4">
                            <legend className="px-1 text-sm font-medium">Kolom {index + 1}</legend>
                            <FormField id={`${idPrefix}-column-${index}-title`} label="Judul" value={typeof column.title === 'string' ? column.title : ''} onChange={(title) => {
                                const next = columns.map((item, itemIndex) => itemIndex === index ? { ...item, title } : item);
                                updateData({ columns: next });
                            }} />
                            <FormField id={`${idPrefix}-column-${index}-text`} label="Teks" value={typeof column.text === 'string' ? column.text : ''} multiline onChange={(text) => {
                                const next = columns.map((item, itemIndex) => itemIndex === index ? { ...item, text } : item);
                                updateData({ columns: next });
                            }} />
                            {columns.length > 2 ? (
                                <button type="button" onClick={() => updateData({ columns: columns.filter((_, itemIndex) => itemIndex !== index) })} className="min-h-11 rounded-md px-3 text-sm text-emergency hover:bg-emergency-soft">
                                    Hapus kolom
                                </button>
                            ) : null}
                        </fieldset>
                    ))}
                    {columns.length < 3 ? (
                        <button type="button" onClick={() => updateData({ columns: [...columns, { title: '', text: '' }] })} className="min-h-11 rounded-md border px-3 text-sm font-medium hover:bg-muted">
                            Tambah kolom
                        </button>
                    ) : null}
                </div>
            );
        }

        if (selected.type === 'cta') {
            return (
                <div className="space-y-4">
                    <FormField id={`${idPrefix}-title`} label="Judul" value={stringValue('title')} onChange={(title) => updateData({ title })} />
                    <FormField id={`${idPrefix}-text`} label="Teks" value={stringValue('text')} multiline onChange={(text) => updateData({ text })} />
                    <FormField id={`${idPrefix}-button-label`} label="Teks tombol" value={stringValue('button_label')} onChange={(button_label) => updateData({ button_label })} />
                    <FormField id={`${idPrefix}-button-url`} label="Tautan tujuan" value={stringValue('button_url')} onChange={(button_url) => updateData({ button_url })} />
                </div>
            );
        }

        if (selected.type === 'list') {
            const items = Array.isArray(data.items) ? data.items.map((item) => typeof item === 'string' ? item : '') : [];
            return (
                <div className="space-y-4">
                    <FormField id={`${idPrefix}-title`} label="Judul" value={stringValue('title')} onChange={(title) => updateData({ title })} />
                    <div className="space-y-1.5">
                        <label htmlFor={`${idPrefix}-variant`} className="block text-sm font-medium">Tampilan</label>
                        <select id={`${idPrefix}-variant`} value={stringValue('variant') || 'bullets'} onChange={(event) => updateData({ variant: event.target.value })} className="h-11 w-full rounded-md border bg-background px-3 text-sm">
                            <option value="bullets">Daftar</option>
                            <option value="steps">Langkah</option>
                        </select>
                    </div>
                    {items.map((item, index) => (
                        <div key={index} className="flex items-start gap-2">
                            <FormField id={`${idPrefix}-item-${index}`} label={`Butir ${index + 1}`} value={item} multiline onChange={(text) => updateData({ items: items.map((current, itemIndex) => itemIndex === index ? text : current) })} />
                            {items.length > 1 ? <button type="button" aria-label={`Hapus butir ${index + 1}`} onClick={() => updateData({ items: items.filter((_, itemIndex) => itemIndex !== index) })} className="mt-6 min-h-11 shrink-0 rounded-md px-3 text-sm text-emergency hover:bg-emergency-soft">Hapus</button> : null}
                        </div>
                    ))}
                    {items.length < 30 ? <button type="button" onClick={() => updateData({ items: [...items, ''] })} className="min-h-11 rounded-md border px-3 text-sm font-medium hover:bg-muted">Tambah butir</button> : null}
                </div>
            );
        }

        if (selected.type === 'quote') {
            return (
                <div className="space-y-4">
                    <FormField id={`${idPrefix}-quote`} label="Kutipan" value={stringValue('quote')} multiline onChange={(quote) => updateData({ quote })} />
                    <FormField id={`${idPrefix}-attribution`} label="Nama atau sumber" value={stringValue('attribution')} onChange={(attribution) => updateData({ attribution })} />
                    <FormField id={`${idPrefix}-role`} label="Keterangan" value={stringValue('role')} onChange={(role) => updateData({ role })} />
                </div>
            );
        }

        if (selected.type === 'gallery') {
            const images = Array.isArray(data.images) ? data.images.filter(isRecord) : [];
            return (
                <div className="space-y-4">
                    {images.map((image, index) => (
                        <fieldset key={index} className="space-y-3 rounded-md border p-4">
                            <legend className="px-1 text-sm font-medium">Gambar {index + 1}</legend>
                            <FormField id={`${idPrefix}-image-${index}-src`} label="URL gambar" value={typeof image.src === 'string' ? image.src : ''} onChange={(src) => updateData({ images: images.map((item, itemIndex) => itemIndex === index ? { ...item, src } : item) })} />
                            <FormField id={`${idPrefix}-image-${index}-alt`} label="Teks alternatif" value={typeof image.alt === 'string' ? image.alt : ''} onChange={(alt) => updateData({ images: images.map((item, itemIndex) => itemIndex === index ? { ...item, alt } : item) })} />
                            <button type="button" onClick={() => updateData({ images: images.filter((_, itemIndex) => itemIndex !== index) })} className="min-h-11 rounded-md px-3 text-sm text-emergency hover:bg-emergency-soft">Hapus gambar</button>
                        </fieldset>
                    ))}
                    {mediaSelector(`${idPrefix}-gallery-media`, '', (src) => {
                        if (src !== '' && !images.some((image) => image.src === src)) {
                            const selectedMedia = imageMedia.find((item) => item.url === src);
                            updateData({ images: [...images, { src, alt: selectedMedia?.name ?? '' }] });
                        }
                    })}
                    {images.length < 12 ? (
                        <button type="button" onClick={() => updateData({ images: [...images, { src: '', alt: '' }] })} className="min-h-11 rounded-md border px-3 text-sm font-medium hover:bg-muted">
                            Tambah gambar
                        </button>
                    ) : null}
                </div>
            );
        }

        if (selected.type === 'stats') {
            const items = Array.isArray(data.items) ? data.items.filter(isRecord) : [];
            return (
                <div className="space-y-4">
                    <FormField id={`${idPrefix}-title`} label="Judul" value={stringValue('title')} onChange={(title) => updateData({ title })} />
                    {items.map((item, index) => (
                        <fieldset key={index} className="space-y-3 rounded-md border p-4">
                            <legend className="px-1 text-sm font-medium">Statistik {index + 1}</legend>
                            <FormField id={`${idPrefix}-stat-${index}-value`} label="Nilai" value={typeof item.value === 'string' ? item.value : ''} onChange={(value) => updateData({ items: items.map((current, itemIndex) => itemIndex === index ? { ...current, value } : current) })} />
                            <FormField id={`${idPrefix}-stat-${index}-label`} label="Label" value={typeof item.label === 'string' ? item.label : ''} onChange={(label) => updateData({ items: items.map((current, itemIndex) => itemIndex === index ? { ...current, label } : current) })} />
                            <FormField id={`${idPrefix}-stat-${index}-note`} label="Keterangan" value={typeof item.note === 'string' ? item.note : ''} onChange={(note) => updateData({ items: items.map((current, itemIndex) => itemIndex === index ? { ...current, note } : current) })} />
                            <button type="button" onClick={() => updateData({ items: items.filter((_, itemIndex) => itemIndex !== index) })} className="min-h-11 rounded-md px-3 text-sm text-emergency hover:bg-emergency-soft">Hapus statistik</button>
                        </fieldset>
                    ))}
                    {items.length < 12 ? <button type="button" onClick={() => updateData({ items: [...items, { value: '', label: '', note: '' }] })} className="min-h-11 rounded-md border px-3 text-sm font-medium hover:bg-muted">Tambah statistik</button> : null}
                </div>
            );
        }

        if (selected.type === 'video') {
            return (
                <div className="space-y-4">
                    <FormField id={`${idPrefix}-url`} label="URL YouTube atau Vimeo" value={stringValue('url')} onChange={(url) => updateData({ url })} />
                    <FormField id={`${idPrefix}-title`} label="Judul video" value={stringValue('title')} onChange={(title) => updateData({ title })} />
                    <p className="text-xs leading-relaxed text-muted-foreground">Video hanya menerima tautan YouTube atau Vimeo.</p>
                </div>
            );
        }

        return (
            <div className="space-y-4">
                {selected.type !== 'home_hero' ? (
                    <FormField id={`${idPrefix}-heading`} label="Judul section" value={stringValue('heading')} onChange={(heading) => updateData({ heading })} />
                ) : null}
                {['home_stats', 'home_services', 'home_doctors', 'home_registration', 'home_posts', 'home_testimonials'].includes(selected.type) ? (
                    <div className="space-y-1.5">
                        <label htmlFor={`${idPrefix}-limit`} className="block text-sm font-medium">Jumlah yang ditampilkan</label>
                        <input
                            id={`${idPrefix}-limit`}
                            type="number"
                            min={1}
                            max={12}
                            value={typeof data.limit === 'number' ? data.limit : 6}
                            onChange={(event) => updateData({ limit: Number(event.target.value) })}
                            className="h-11 w-full rounded-md border bg-background px-3 text-sm"
                        />
                    </div>
                ) : null}
                {selected.type === 'home_testimonials' ? <p className="text-xs leading-relaxed text-muted-foreground">Bagian ini hanya tampil jika ada testimoni yang tersimpan dan telah mendapat persetujuan publikasi.</p> : null}
                {selected.type === 'home_hero' ? <p className="text-xs leading-relaxed text-muted-foreground">Banner menggunakan judul dan ringkasan halaman, gambar resmi rumah sakit, serta pencarian dokter aktif.</p> : null}
            </div>
        );
    }

    const canvasWidth = previewWidth === 'mobile' ? 'max-w-[390px]' : previewWidth === 'tablet' ? 'max-w-[768px]' : 'max-w-none';

    return (
        <section aria-label="Penyusun halaman" className="overflow-hidden rounded-lg border bg-background">
            <div className="grid min-w-0 lg:grid-cols-[210px_minmax(0,1fr)]">
                <aside className="space-y-5 border-b bg-surface p-4 lg:border-b-0 lg:border-r">
                    <div>
                        <h2 className="text-sm font-semibold text-foreground">Tambah blok</h2>
                        <p className="mt-1 text-xs leading-relaxed text-muted-foreground">Pilih jenis konten untuk ditambahkan ke halaman.</p>
                    </div>
                    <div className="grid grid-cols-2 gap-2 lg:grid-cols-1">
                        {commonBlocks.map((block) => (
                            <button key={block.type} type="button" onClick={() => addSection(block.type)} className="min-h-11 rounded-md border bg-background px-3 py-2 text-left text-xs font-medium text-foreground hover:border-primary hover:bg-accent-soft">
                                {block.label}
                            </button>
                        ))}
                    </div>
                    {isHomepage ? (
                        <div className="space-y-2 border-t pt-4">
                            <h3 className="text-sm font-semibold text-foreground">Data beranda</h3>
                            <div className="grid grid-cols-2 gap-2 lg:grid-cols-1">
                                {homepageBlocks.filter((block) => !layout.sections.some((section) => section.type === block.type)).map((block) => (
                                    <button key={block.type} type="button" onClick={() => addSection(block.type)} className="min-h-11 rounded-md border bg-background px-3 py-2 text-left text-xs font-medium text-foreground hover:border-primary hover:bg-accent-soft">
                                        {block.label}
                                    </button>
                                ))}
                                {homepageBlocks.every((block) => layout.sections.some((section) => section.type === block.type)) ? (
                                    <p className="col-span-2 text-xs leading-relaxed text-muted-foreground lg:col-span-1">Semua section data beranda sudah ada.</p>
                                ) : null}
                            </div>
                        </div>
                    ) : null}
                </aside>

                <div className="min-w-0 space-y-4 p-4 sm:p-5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-sm font-semibold text-foreground">Pratinjau halaman</h2>
                            <p className="mt-1 text-xs text-muted-foreground">Pilih blok untuk mengatur kontennya. Gunakan tombol posisi untuk memindahkan blok dengan keyboard.</p>
                        </div>
                        <div className="flex flex-wrap gap-2" aria-label="Ukuran pratinjau">
                            {([
                                ['wide', 'Lebar'],
                                ['tablet', 'Tablet'],
                                ['mobile', 'Ponsel'],
                            ] as const).map(([width, label]) => (
                                <button key={width} type="button" aria-pressed={previewWidth === width} onClick={() => setPreviewWidth(width)} className={`min-h-11 rounded-md border px-3 text-xs font-medium ui-transition ${previewWidth === width ? 'border-primary bg-accent-soft text-accent-ink' : 'bg-surface text-secondary-foreground hover:bg-muted'}`}>
                                    {label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className={`mx-auto min-h-64 w-full overflow-hidden rounded-lg border bg-white transition-[max-width] duration-200 ${canvasWidth}`}>
                        <div className="border-b bg-background px-5 py-4">
                            <h3 className="font-display text-xl font-medium text-foreground">{title || 'Judul halaman'}</h3>
                            {excerpt !== '' ? <p className="mt-1 text-sm leading-relaxed text-secondary-foreground">{excerpt}</p> : null}
                        </div>

                        {layout.sections.length === 0 ? (
                            <div className="m-4 rounded-lg border border-dashed p-8 text-center">
                                <p className="text-sm font-medium text-foreground">Belum ada section</p>
                                <p className="mt-1 text-sm text-muted-foreground">Pilih blok di panel kiri untuk mulai menyusun halaman.</p>
                            </div>
                        ) : (
                            <ol aria-label="Urutan section halaman" className="space-y-2 p-3 sm:p-4">
                                {layout.sections.map((section, index) => (
                                    <li
                                        key={section.id}
                                        onDragOver={(event) => event.preventDefault()}
                                        onDrop={(event) => {
                                            event.preventDefault();
                                            const sourceId = event.dataTransfer.getData('text/plain') || draggingId;
                                            if (sourceId) {
                                                reorder(sourceId, section.id);
                                            }
                                            setDraggingId(null);
                                        }}
                                        className={`rounded-md border bg-background p-3 transition-colors ${selectedId === section.id ? 'border-primary ring-1 ring-primary/20' : 'hover:border-primary/50'} ${draggingId === section.id ? 'opacity-50' : ''}`}
                                    >
                                        <div className="flex items-center gap-2">
                                            <button
                                                type="button"
                                                draggable
                                                onDragStart={(event) => {
                                                    setDraggingId(section.id);
                                                    event.dataTransfer.setData('text/plain', section.id);
                                                    event.dataTransfer.effectAllowed = 'move';
                                                }}
                                                onDragEnd={() => setDraggingId(null)}
                                                aria-label={`Geser ${sectionLabel(section.type)}`}
                                                className="inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-md border bg-surface text-xs font-medium text-muted-foreground hover:bg-muted"
                                            >
                                                Pindah
                                            </button>
                                            <button
                                                type="button"
                                                aria-pressed={selectedId === section.id}
                                                onClick={() => setSelectedId(section.id)}
                                                className="min-h-11 min-w-0 flex-1 cursor-pointer rounded-md px-2 text-left hover:bg-muted"
                                            >
                                                <span className="block text-[11px] font-medium text-muted-foreground">{sectionLabel(section.type)}</span>
                                                <span className="mt-0.5 block truncate text-sm font-medium text-foreground">{sectionHeading(section, title)}</span>
                                                <span className="mt-0.5 block truncate text-xs text-secondary-foreground">{previewDescription(section)}</span>
                                            </button>
                                            <div className="flex shrink-0 gap-1">
                                                <button type="button" aria-label={`Pindahkan ${sectionLabel(section.type)} ke atas`} disabled={index === 0} onClick={() => moveBy(index, -1)} className="min-h-11 min-w-11 rounded-md border bg-surface text-sm hover:bg-muted disabled:cursor-not-allowed disabled:opacity-50">Atas</button>
                                                <button type="button" aria-label={`Pindahkan ${sectionLabel(section.type)} ke bawah`} disabled={index === layout.sections.length - 1} onClick={() => moveBy(index, 1)} className="min-h-11 min-w-11 rounded-md border bg-surface text-sm hover:bg-muted disabled:cursor-not-allowed disabled:opacity-50">Bawah</button>
                                                <button type="button" aria-label={`Hapus ${sectionLabel(section.type)}`} onClick={() => removeSection(section.id)} className="min-h-11 min-w-11 rounded-md border bg-surface px-2 text-sm text-emergency hover:bg-emergency-soft">Hapus</button>
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </div>

                    <p className="sr-only" aria-live="polite">{announcement}</p>

                    <div className="space-y-4 rounded-lg border bg-surface p-4">
                        <div className="flex items-center justify-between gap-3 border-b pb-3">
                            <div>
                                <h3 className="text-sm font-semibold text-foreground">{selected ? `Atur: ${sectionLabel(selected.type)}` : 'Pengaturan section'}</h3>
                                <p className="mt-1 text-xs text-muted-foreground">Perubahan diterapkan langsung pada pratinjau.</p>
                            </div>
                            {selected ? <span className="text-xs text-muted-foreground">{layout.sections.findIndex((section) => section.id === selected.id) + 1} dari {layout.sections.length}</span> : null}
                        </div>
                        {renderSettings()}
                    </div>
                </div>
            </div>
        </section>
    );
}

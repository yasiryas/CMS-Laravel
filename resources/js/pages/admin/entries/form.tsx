import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import SelectField from '@/components/admin/select-field';
import SeoPanel from '@/components/admin/seo-panel';
import RichTextEditor from '@/components/editor/rich-text-editor';
import SectionBuilder, { toLegacyDocument } from '@/components/editor/section-builder';
import type { PageProps } from '@/types';

type Option = { id: number; name: string; handle?: string };
type TermOption = { id: number; name: string; taxonomy?: string };
type StatusOption = { value: string; label: string };
type Revision = { id: number; note?: string | null; created_at?: string | null; user?: string | null };
type Entry = {
    id: number;
    content_type_id: number;
    type_handle?: string;
    title: string;
    slug: string;
    excerpt?: string | null;
    content: Record<string, unknown> | null;
    status: string;
    published_at?: string | null;
    scheduled_at?: string | null;
    term_ids: number[];
    focus_keyword?: string | null;
    meta_title?: string | null;
    meta_description?: string | null;
    canonical_url?: string | null;
    og_image?: string | null;
    og_title?: string | null;
    og_description?: string | null;
    twitter_title?: string | null;
    twitter_description?: string | null;
    twitter_image?: string | null;
    schema_type?: string | null;
    breadcrumb_title?: string | null;
    cornerstone?: boolean;
    robots_nofollow?: boolean;
    robots_advanced?: { noarchive?: boolean; nosnippet?: boolean; noimageindex?: boolean } | null;
    noindex?: boolean;
    revisions?: Revision[];
} | null;
type MediaItem = { id: number; url: string; name: string; mime_type: string };
type MediaPayload = { media: MediaItem[]; current_page: number; last_page: number; total: number };
type Props = PageProps<{ entry: Entry; contentTypes: Option[]; statuses: StatusOption[]; terms: TermOption[]; media: MediaPayload }>;

function EntryFormContent({ entry, contentTypes, statuses, terms, media }: Props) {
    const isEdit = !!entry;
    const params = new URLSearchParams(window.location.search);
    const typeHandle = params.get('type');
    const defaultType = contentTypes.find((t) => t.handle === typeHandle)?.id ?? contentTypes[0]?.id;
    const [autosaveState, setAutosaveState] = useState<'idle' | 'saving' | 'saved' | 'error'>('idle');
    const [lastSavedAt, setLastSavedAt] = useState<string | null>(null);
    const [contentTypeError, setContentTypeError] = useState<string | null>(null);
    const [slugError, setSlugError] = useState<string | null>(null);
    const [previewError, setPreviewError] = useState<string | null>(null);
    const initialData = useRef('');

    const form = useForm({
        content_type_id: entry?.content_type_id ?? defaultType ?? '',
        title: entry?.title ?? '',
        slug: entry?.slug ?? '',
        excerpt: entry?.excerpt ?? '',
        content: entry?.content ?? null as Record<string, unknown> | null,
        status: entry?.status ?? 'draft',
        published_at: entry?.published_at ?? '',
        scheduled_at: entry?.scheduled_at ?? '',
        term_ids: entry?.term_ids ?? [] as number[],
        focus_keyword: entry?.focus_keyword ?? '',
        meta_title: entry?.meta_title ?? '',
        meta_description: entry?.meta_description ?? '',
        canonical_url: entry?.canonical_url ?? '',
        og_image: entry?.og_image ?? '',
        og_title: entry?.og_title ?? '',
        og_description: entry?.og_description ?? '',
        twitter_title: entry?.twitter_title ?? '',
        twitter_description: entry?.twitter_description ?? '',
        twitter_image: entry?.twitter_image ?? '',
        schema_type: entry?.schema_type ?? '',
        breadcrumb_title: entry?.breadcrumb_title ?? '',
        cornerstone: Boolean(entry?.cornerstone),
        robots_nofollow: Boolean(entry?.robots_nofollow),
        robots_advanced: {
            noarchive: Boolean(entry?.robots_advanced?.noarchive),
            nosnippet: Boolean(entry?.robots_advanced?.nosnippet),
            noimageindex: Boolean(entry?.robots_advanced?.noimageindex),
        },
        noindex: entry?.noindex ?? false,
    });

    const selectedContentType = contentTypes.find((type) => type.id === Number(form.data.content_type_id));
    const isBuilderType = selectedContentType?.handle === 'post' || selectedContentType?.handle === 'page';
    const isHomepage = selectedContentType?.handle === 'page' && form.data.slug.trim().toLowerCase() === 'home';

    function changeContentType(contentTypeId: number) {
        const nextContentType = contentTypes.find((type) => type.id === contentTypeId);
        const nextSupportsBuilder = nextContentType?.handle === 'post' || nextContentType?.handle === 'page';
        const content = form.data.content;

        if (isBuilderType && !nextSupportsBuilder && content?.type === 'section-builder') {
            const legacyDocument = toLegacyDocument(content);
            if (legacyDocument === null) {
                setContentTypeError('Hapus blok selain teks dan gambar sebelum mengganti tipe konten.');
                return;
            }
            form.setData('content', legacyDocument);
        }

        if (nextContentType?.handle === 'post'
            && content?.type === 'section-builder'
            && Array.isArray(content.sections)
            && content.sections.some((section) => typeof section === 'object' && section !== null && 'type' in section && String(section.type).startsWith('home_'))) {
            setContentTypeError('Hapus section dinamis beranda sebelum mengubah tipe menjadi Post.');
            return;
        }

        setContentTypeError(null);
        setSlugError(null);
        form.setData('content_type_id', contentTypeId);
    }

    function changeSlug(slug: string) {
        const content = form.data.content;
        const containsHomepageSections = content?.type === 'section-builder'
            && Array.isArray(content.sections)
            && content.sections.some((section) => typeof section === 'object' && section !== null && 'type' in section && String(section.type).startsWith('home_'));

        if (isHomepage && slug.trim().toLowerCase() !== 'home' && containsHomepageSections) {
            setSlugError('Hapus section data beranda sebelum mengubah slug halaman.');
            return;
        }

        setSlugError(null);
        form.setData('slug', slug);
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        if (isEdit) form.put(`/admin/entries/${entry.id}`);
        else form.post('/admin/entries');
    }

    function toggleTerm(id: number) {
        form.setData('term_ids', form.data.term_ids.includes(id) ? form.data.term_ids.filter((t) => t !== id) : [...form.data.term_ids, id]);
    }

    const [mediaPage, setMediaPage] = useState(1);
    const [mediaSearch, setMediaSearch] = useState('');
    const [allMedia, setAllMedia] = useState<MediaItem[]>(media.media);
    const [mediaLoading, setMediaLoading] = useState(false);
    const [mediaHasMore, setMediaHasMore] = useState(media.current_page < media.last_page);

    function loadMoreMedia() {
        if (mediaLoading || !mediaHasMore) return;
        setMediaLoading(true);
        const nextPage = mediaPage + 1;
        router.get('/admin/entries/load-media', { page: nextPage, search: mediaSearch }, {
            only: ['media'],
            onSuccess: (page) => {
                const payload = page.props.media as MediaPayload;
                setAllMedia((prev) => [...prev, ...payload.media]);
                setMediaPage(payload.current_page);
                setMediaHasMore(payload.current_page < payload.last_page);
                setMediaLoading(false);
            },
            onError: () => setMediaLoading(false),
        });
    }

    function searchMedia(query: string) {
        setMediaSearch(query);
        setMediaPage(1);
        setMediaLoading(true);
        router.get('/admin/entries/load-media', { page: 1, search: query }, {
            only: ['media'],
            onSuccess: (page) => {
                const payload = page.props.media as MediaPayload;
                setAllMedia(payload.media);
                setMediaPage(payload.current_page);
                setMediaHasMore(payload.current_page < payload.last_page);
                setMediaLoading(false);
            },
            onError: () => setMediaLoading(false),
        });
    }

    function previewEntry() {
        if (!entry) {
            return;
        }

        const previewWindow = window.open('about:blank', '_blank');
        if (!previewWindow) {
            setPreviewError('Pratinjau tidak dibuka. Izinkan tab baru di browser lalu coba lagi.');
            return;
        }

        previewWindow.opener = null;
        setPreviewError(null);
        router.put(`/admin/entries/${entry.id}/autosave`, form.data, {
            preserveScroll: true,
            preserveState: true,
            only: [],
            onStart: () => setAutosaveState('saving'),
            onSuccess: () => {
                initialData.current = JSON.stringify(form.data);
                setAutosaveState('saved');
                setLastSavedAt(new Date().toLocaleTimeString());
                if (!previewWindow.closed) {
                    previewWindow.location.href = `/admin/entries/${entry.id}/preview`;
                }
            },
            onError: (errors) => {
                previewWindow.close();
                setAutosaveState('error');
                const message = Object.values(errors).find((error): error is string => typeof error === 'string');
                setPreviewError(message ?? 'Pratinjau gagal disimpan. Periksa kesalahan pada formulir.');
            },
        });
    }

    useEffect(() => { initialData.current = JSON.stringify(form.data); }, []);

    useEffect(() => {
        const dirty = JSON.stringify(form.data) !== initialData.current;
        const handler = (event: BeforeUnloadEvent) => { if (!dirty) return; event.preventDefault(); event.returnValue = ''; };
        window.addEventListener('beforeunload', handler);
        return () => window.removeEventListener('beforeunload', handler);
    }, [form.data]);

    useEffect(() => {
        if (!isEdit || !entry) return;
        const dirty = JSON.stringify(form.data) !== initialData.current;
        if (!dirty || form.data.title.trim() === '') return;
        const timer = window.setTimeout(() => {
            router.put(`/admin/entries/${entry.id}/autosave`, form.data, {
                preserveScroll: true, preserveState: true, only: [],
                onStart: () => setAutosaveState('saving'),
                onSuccess: () => { initialData.current = JSON.stringify(form.data); setAutosaveState('saved'); setLastSavedAt(new Date().toLocaleTimeString()); },
                onError: () => setAutosaveState('error'),
            });
        }, 30000);
        return () => window.clearTimeout(timer);
    }, [entry, form.data, isEdit]);

    const isDirty = JSON.stringify(form.data) !== initialData.current;
    const autosaveLabel = !isEdit ? 'Simpan manual untuk draft baru.' : autosaveState === 'saving' ? 'Menyimpan draft...' : autosaveState === 'saved' ? `Draft tersimpan ${lastSavedAt ?? ''}`.trim() : autosaveState === 'error' ? 'Autosave gagal.' : isDirty ? 'Ada perubahan belum tersimpan.' : 'Semua perubahan tersimpan.';

    return (
        <AppLayout title={isEdit ? 'Edit Konten' : 'Tambah Konten'}>
            <Head title={isEdit ? 'Edit Konten' : 'Tambah Konten'} />
            <div className="flex flex-wrap items-start justify-between gap-3">
                <PageHeader title={isEdit ? 'Edit konten' : 'Tambah konten'} description="Tulis dan atur publikasi konten." />
                <div className="space-y-1">
                    <button type="button" disabled={!isEdit || form.processing || autosaveState === 'saving'} onClick={previewEntry} className="min-h-11 rounded-md border bg-background px-4 text-sm font-medium hover:bg-muted disabled:cursor-not-allowed disabled:opacity-50">
                        Pratinjau
                    </button>
                    {!isEdit ? <p className="text-xs text-muted-foreground">Simpan dulu untuk membuka pratinjau.</p> : null}
                    {previewError ? <p role="alert" className="max-w-xs text-xs text-emergency">{previewError}</p> : null}
                </div>
            </div>

            <form onSubmit={submit} className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
                <div className="space-y-4">
                    <div className="space-y-4 rounded-lg border bg-background p-6">
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="title">Judul</label>
                        <input id="title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required />
                        {form.errors.title ? <p className="mt-1 text-sm text-red-600">{form.errors.title}</p> : null}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="slug">Slug</label>
                        <input id="slug" value={form.data.slug} onChange={(e) => changeSlug(e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" placeholder="otomatis-dari-judul" />
                        {form.errors.slug ? <p className="mt-1 text-sm text-red-600">{form.errors.slug}</p> : null}
                        {slugError ? <p role="alert" className="mt-1 text-xs text-emergency">{slugError}</p> : null}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="excerpt">Excerpt</label>
                        <textarea id="excerpt" value={form.data.excerpt} onChange={(e) => form.setData('excerpt', e.target.value)} className="min-h-24 w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" />
                    </div>
                    <div>
                        <p className="mb-1 block text-sm font-medium">Konten</p>
                        {isBuilderType ? (
                            <SectionBuilder
                                key={`${entry?.id ?? 'new'}:${selectedContentType?.handle ?? ''}:${isHomepage ? 'home' : 'page'}`}
                                value={form.data.content}
                                isHomepage={isHomepage}
                                title={form.data.title}
                                excerpt={form.data.excerpt}
                                media={allMedia}
                                onChange={(value) => {
                                    setContentTypeError(null);
                                    setSlugError(null);
                                    form.setData('content', value);
                                }}
                            />
                        ) : (
                            <RichTextEditor value={form.data.content} onChange={(value) => form.setData('content', value)} media={allMedia} />
                        )}
                        {form.errors.content ? <p className="mt-1 text-sm text-red-600">{form.errors.content}</p> : null}
                    </div>
                </div>

                    <SeoPanel
                        data={{
                            focus_keyword: form.data.focus_keyword,
                            meta_title: form.data.meta_title,
                            meta_description: form.data.meta_description,
                            canonical_url: form.data.canonical_url,
                            og_image: form.data.og_image,
                            og_title: form.data.og_title,
                            og_description: form.data.og_description,
                            twitter_title: form.data.twitter_title,
                            twitter_description: form.data.twitter_description,
                            twitter_image: form.data.twitter_image,
                            schema_type: form.data.schema_type,
                            breadcrumb_title: form.data.breadcrumb_title,
                            cornerstone: form.data.cornerstone,
                            robots_nofollow: form.data.robots_nofollow,
                            robots_advanced: form.data.robots_advanced,
                            noindex: form.data.noindex,
                        }}
                        context={{
                            title: form.data.title,
                            slug: form.data.slug,
                            excerpt: form.data.excerpt,
                            content: form.data.content,
                        }}
                        media={allMedia}
                        onChange={(patch) => form.setData(patch)}
                    />
                </div>

                <div className="space-y-4 xl:sticky xl:top-6 xl:self-start">
                    <div className="rounded-lg border bg-background p-5 space-y-4">
                        <div>
                            <label id="content_type_id-label" className="mb-1 block text-sm font-medium" htmlFor="content_type_id">Tipe</label>
                            <SelectField
                                id="content_type_id"
                                labelId="content_type_id-label"
                                value={form.data.content_type_id}
                                options={contentTypes.map((type) => ({ value: type.id, label: type.name }))}
                                onChange={(value) => changeContentType(Number(value))}
                            />
                            {contentTypeError ? <p role="alert" className="mt-1 text-xs text-emergency">{contentTypeError}</p> : null}
                        </div>
                        <div>
                            <label id="status-label" className="mb-1 block text-sm font-medium" htmlFor="status">Status</label>
                            <SelectField
                                id="status"
                                labelId="status-label"
                                value={form.data.status}
                                options={statuses.map((status) => ({ value: status.value, label: status.label }))}
                                onChange={(value) => form.setData('status', value)}
                            />
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="published_at">Terbit pada</label>
                            <input id="published_at" type="datetime-local" value={form.data.published_at} onChange={(e) => form.setData('published_at', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="scheduled_at">Jadwalkan</label>
                            <input id="scheduled_at" type="datetime-local" value={form.data.scheduled_at} onChange={(e) => form.setData('scheduled_at', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div className="rounded-lg border bg-background p-5">
                        <p className="mb-2 text-sm font-medium">Kategori / Tag</p>
                        <div className="max-h-48 space-y-2 overflow-auto">
                            {terms.map((term) => (
                                <label key={term.id} className="flex items-center gap-2 text-sm">
                                    <input type="checkbox" checked={form.data.term_ids.includes(term.id)} onChange={() => toggleTerm(term.id)} />
                                    <span>{term.name}</span>
                                    <span className="text-xs text-muted-foreground">({term.taxonomy})</span>
                                </label>
                            ))}
                            {terms.length === 0 ? <p className="text-sm text-muted-foreground">Belum ada term.</p> : null}
                        </div>
                    </div>

                    {isEdit && entry?.revisions?.length ? (
                        <div className="rounded-lg border bg-background p-5">
                            <p className="mb-3 text-sm font-medium">Revisi</p>
                            <div className="space-y-3">
                                {entry.revisions.map((revision) => (
                                    <div key={revision.id} className="flex items-center justify-between gap-3 text-sm">
                                        <div>
                                            <div>{revision.note ?? 'Revisi'}</div>
                                            <div className="text-xs text-muted-foreground">{revision.created_at ?? '-'} {revision.user ? `· ${revision.user}` : ''}</div>
                                        </div>
                                        <button type="button" className="underline underline-offset-4" onClick={() => router.post(`/admin/entries/${entry.id}/revisions/${revision.id}/restore`)}>Pulihkan</button>
                                    </div>
                                ))}
                            </div>
                        </div>
                    ) : null}

                    <div className="space-y-2">
                        <p className={`text-xs ${autosaveState === 'error' ? 'text-red-600' : 'text-muted-foreground'}`}>{autosaveLabel}</p>
                        <div className="flex gap-3">
                            <button type="submit" disabled={form.processing} className="inline-flex rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">Simpan</button>
                            <Link href="/admin/entries" className="inline-flex rounded-md border px-4 py-2 text-sm font-medium">Batal</Link>
                        </div>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}

export default function EntryForm(props: Props) {
    return <EntryFormContent key={props.entry?.id ?? 'new'} {...props} />;
}

import { useEffect, useState } from 'react';
import SelectField from '@/components/admin/select-field';

type MediaItem = { id: number; url: string; name: string; mime_type: string };

export type RobotsAdvanced = {
    noarchive: boolean;
    nosnippet: boolean;
    noimageindex: boolean;
};

export type SeoFields = {
    focus_keyword: string;
    meta_title: string;
    meta_description: string;
    canonical_url: string;
    og_image: string;
    og_title: string;
    og_description: string;
    twitter_title: string;
    twitter_description: string;
    twitter_image: string;
    schema_type: string;
    breadcrumb_title: string;
    cornerstone: boolean;
    robots_nofollow: boolean;
    robots_advanced: RobotsAdvanced;
    noindex: boolean;
};

export type SeoContext = {
    title: string;
    slug: string;
    excerpt: string;
    content: Record<string, unknown> | null;
};

type AnalysisResult = {
    id: string;
    label: string;
    status: 'good' | 'ok' | 'bad';
    message: string;
};

type AnalysisSummary = {
    score: number;
    rating: string;
    results: AnalysisResult[];
};

type SeoAnalysis = {
    seo: AnalysisSummary;
    readability: AnalysisSummary;
    keyphrase_density: number;
    keyphrase_count: number;
    word_count: number;
    seo_title_length: number;
    meta_description_length: number;
};

type Props = {
    data: SeoFields;
    context: SeoContext;
    media: MediaItem[];
    onChange: (patch: Partial<SeoFields>) => void;
};

const SCHEMA_TYPE_OPTIONS = [
    { value: '', label: 'Otomatis (WebPage / Article)' },
    { value: 'WebPage', label: 'WebPage' },
    { value: 'Article', label: 'Article' },
    { value: 'BlogPosting', label: 'BlogPosting' },
    { value: 'NewsArticle', label: 'NewsArticle' },
    { value: 'CollectionPage', label: 'CollectionPage' },
    { value: 'MedicalWebPage', label: 'MedicalWebPage' },
    { value: 'AboutPage', label: 'AboutPage' },
    { value: 'ContactPage', label: 'ContactPage' },
    { value: 'FAQPage', label: 'FAQPage' },
    { value: 'ItemList', label: 'ItemList' },
];

const TABS = [
    { value: 'seo', label: 'SEO' },
    { value: 'social', label: 'Media Sosial' },
    { value: 'schema', label: 'Skema' },
    { value: 'advanced', label: 'Lanjutan' },
] as const;

type TabValue = (typeof TABS)[number]['value'];

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

function scoreTone(rating: string): string {
    if (rating === 'good') return 'bg-emerald-100 text-emerald-800';
    if (rating === 'ok') return 'bg-amber-100 text-amber-800';
    return 'bg-red-100 text-red-800';
}

function ratingLabel(rating: string): string {
    if (rating === 'good') return 'Baik';
    if (rating === 'ok') return 'Cukup';
    return 'Perlu perbaikan';
}

function statusDot(status: AnalysisResult['status']): string {
    if (status === 'good') return 'bg-emerald-500';
    if (status === 'ok') return 'bg-amber-500';
    return 'bg-red-500';
}

function LengthMeter({ length, min, max }: { length: number; min: number; max: number }) {
    const percent = Math.min(100, Math.round((length / max) * 100));
    const tone = length === 0 ? 'bg-muted' : length < min ? 'bg-amber-500' : length <= max ? 'bg-emerald-500' : 'bg-red-500';

    return (
        <div className="mt-1.5 space-y-1">
            <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                <div className={`h-full transition-all ${tone}`} style={{ width: `${percent}%` }} />
            </div>
            <p className="text-[11px] text-muted-foreground">{length} karakter</p>
        </div>
    );
}

function ScoreBadge({ label, summary }: { label: string; summary: AnalysisSummary }) {
    return (
        <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ${scoreTone(summary.rating)}`}>
            <span>{label}</span>
            <span className="font-mono tabular-nums">{summary.score}</span>
        </span>
    );
}

function AnalysisList({ title, summary, analyzing }: { title: string; summary: AnalysisSummary | null; analyzing: boolean }) {
    return (
        <div className="rounded-lg border">
            <div className="flex items-center justify-between gap-2 border-b px-3 py-2">
                <p className="text-sm font-medium text-foreground">{title}</p>
                {summary ? (
                    <span className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${scoreTone(summary.rating)}`}>
                        {summary.score} · {ratingLabel(summary.rating)}
                    </span>
                ) : (
                    <span className="text-[11px] text-muted-foreground">{analyzing ? 'Menganalisis...' : 'Menunggu'}</span>
                )}
            </div>
            {summary ? (
                <ul className="max-h-72 space-y-1.5 overflow-auto p-3">
                    {summary.results.map((result) => (
                        <li key={result.id} className="flex gap-2 text-xs leading-relaxed">
                            <span className={`mt-1.5 size-2 shrink-0 rounded-full ${statusDot(result.status)}`} aria-hidden="true" />
                            <span>
                                <span className="font-medium text-foreground">{result.label}: </span>
                                <span className="text-muted-foreground">{result.message}</span>
                            </span>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="p-3 text-xs text-muted-foreground">{analyzing ? 'Analisis sedang diproses...' : 'Belum ada hasil analisis.'}</p>
            )}
        </div>
    );
}

function ImageField({
    id,
    label,
    value,
    media,
    onChange,
}: {
    id: string;
    label: string;
    value: string;
    media: MediaItem[];
    onChange: (value: string) => void;
}) {
    const imageOptions = media
        .filter((item) => item.mime_type.startsWith('image/'))
        .map((item) => ({ value: item.url, label: item.name }));
    const deduped = Array.from(new Map(imageOptions.map((option) => [option.value, option])).values());
    if (value && !deduped.some((option) => option.value === value)) {
        deduped.unshift({ value, label: 'URL saat ini' });
    }

    return (
        <div className="space-y-1.5">
            <label id={`${id}-label`} className="block text-sm font-medium" htmlFor={id}>
                {label}
            </label>
            <input
                id={id}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2"
                placeholder="https://... atau /storage/..."
            />
            <label id={`${id}-media-label`} className="sr-only" htmlFor={`${id}-media`}>
                Pilih {label} dari media
            </label>
            <SelectField
                id={`${id}-media`}
                labelId={`${id}-media-label`}
                value={value}
                options={deduped}
                onChange={onChange}
                placeholder="Pilih gambar dari media"
                searchable
            />
            {value ? (
                <button type="button" onClick={() => onChange('')} className="text-xs text-muted-foreground underline underline-offset-2 hover:text-foreground">
                    Kosongkan gambar
                </button>
            ) : null}
        </div>
    );
}

export default function SeoPanel({ data, context, media, onChange }: Props) {
    const [tab, setTab] = useState<TabValue>('seo');
    const [previewDevice, setPreviewDevice] = useState<'desktop' | 'mobile'>('desktop');
    const [analysis, setAnalysis] = useState<SeoAnalysis | null>(null);
    const [analyzing, setAnalyzing] = useState(false);
    const [analysisError, setAnalysisError] = useState(false);

    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            setAnalyzing(true);
            try {
                const response = await fetch('/admin/seo/analyze', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({
                        title: context.title,
                        slug: context.slug,
                        excerpt: context.excerpt,
                        content: context.content,
                        focus_keyword: data.focus_keyword,
                        meta_title: data.meta_title,
                        meta_description: data.meta_description,
                    }),
                    signal: controller.signal,
                });
                if (!response.ok) {
                    throw new Error('Analisis SEO gagal dimuat.');
                }
                const result = (await response.json()) as SeoAnalysis;
                setAnalysis(result);
                setAnalysisError(false);
            } catch (error) {
                if ((error as Error).name !== 'AbortError') {
                    setAnalysisError(true);
                }
            } finally {
                if (!controller.signal.aborted) {
                    setAnalyzing(false);
                }
            }
        }, 700);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [context.title, context.slug, context.excerpt, context.content, data.focus_keyword, data.meta_title, data.meta_description]);

    const seoTitle = data.meta_title.trim() || context.title.trim() || 'Judul halaman';
    const seoDescription = data.meta_description.trim() || context.excerpt.trim() || 'Tulis meta description atau excerpt agar cuplikan di hasil pencarian muncul.';
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    const cleanSlug = context.slug.trim().replace(/^\/+/, '');
    const previewUrl = data.canonical_url.trim() || `${origin}/${cleanSlug || 'halaman'}`;
    const displayUrl = previewUrl.replace(/^https?:\/\//, '').replace(/\/$/, '');

    const ogTitle = data.og_title.trim() || seoTitle;
    const ogDescription = data.og_description.trim() || seoDescription;
    const ogImage = data.og_image.trim();
    const twitterTitle = data.twitter_title.trim() || ogTitle;

    const robotsParts = [data.noindex ? 'noindex' : 'index', data.robots_nofollow ? 'nofollow' : 'follow'];
    if (data.robots_advanced.noarchive) robotsParts.push('noarchive');
    if (data.robots_advanced.nosnippet) robotsParts.push('nosnippet');
    if (data.robots_advanced.noimageindex) robotsParts.push('noimageindex');

    return (
        <section className="space-y-5 rounded-lg border bg-background p-6" aria-labelledby="seo-panel-title">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="seo-panel-title" className="text-base font-semibold text-foreground">SEO</h2>
                    <p className="text-xs text-muted-foreground">Optimalkan judul, deskripsi, media sosial, skema, dan keterbacaan konten.</p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    {analysis ? (
                        <>
                            <ScoreBadge label="SEO" summary={analysis.seo} />
                            <ScoreBadge label="Keterbacaan" summary={analysis.readability} />
                        </>
                    ) : (
                        <span className="text-xs text-muted-foreground">{analyzing ? 'Menganalisis...' : 'Belum ada analisis'}</span>
                    )}
                </div>
            </div>

            <div>
                <label className="mb-1 block text-sm font-medium" htmlFor="focus_keyword">Kata kunci fokus</label>
                <input
                    id="focus_keyword"
                    value={data.focus_keyword}
                    onChange={(event) => onChange({ focus_keyword: event.target.value })}
                    className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2"
                    placeholder="mis. jadwal dokter spesialis"
                />
                {analysis ? (
                    <p className="mt-1 text-xs text-muted-foreground">
                        {analysis.word_count} kata · kepadatan kata kunci {analysis.keyphrase_density}% · muncul {analysis.keyphrase_count} kali
                    </p>
                ) : null}
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <div className="space-y-5">
                    <div className="rounded-lg border p-4">
                        <div className="mb-3 flex items-center justify-between gap-2">
                            <p className="text-sm font-medium text-foreground">Pratinjau Google</p>
                            <div className="inline-flex rounded-md border p-0.5 text-xs">
                                <button
                                    type="button"
                                    onClick={() => setPreviewDevice('desktop')}
                                    aria-pressed={previewDevice === 'desktop'}
                                    className={`rounded px-2.5 py-1 font-medium ${previewDevice === 'desktop' ? 'bg-muted text-foreground' : 'text-muted-foreground'}`}
                                >
                                    Desktop
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setPreviewDevice('mobile')}
                                    aria-pressed={previewDevice === 'mobile'}
                                    className={`rounded px-2.5 py-1 font-medium ${previewDevice === 'mobile' ? 'bg-muted text-foreground' : 'text-muted-foreground'}`}
                                >
                                    Ponsel
                                </button>
                            </div>
                        </div>
                        <div className={`rounded-lg border bg-white p-4 ${previewDevice === 'mobile' ? 'mx-auto max-w-sm' : ''}`}>
                            <div className="flex items-center gap-2">
                                <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-[10px] font-semibold text-muted-foreground" aria-hidden="true">
                                    {(displayUrl.charAt(0) || 'S').toUpperCase()}
                                </span>
                                <div className="min-w-0 text-xs">
                                    <p className="truncate text-foreground">{displayUrl.split('/')[0] || 'situs'}</p>
                                    <p className="truncate text-muted-foreground">{displayUrl}</p>
                                </div>
                            </div>
                            <p className={`mt-2 break-words text-[#1a0dab] ${previewDevice === 'mobile' ? 'line-clamp-3 text-[17px]' : 'line-clamp-2 text-[19px]'} leading-snug`}>
                                {seoTitle}
                            </p>
                            <p className={`mt-1 break-words text-[#4d5156] ${previewDevice === 'mobile' ? 'line-clamp-3' : 'line-clamp-2'} text-sm leading-relaxed`}>
                                {seoDescription}
                            </p>
                        </div>
                        <div className="mt-3 grid gap-3 sm:grid-cols-2">
                            <div>
                                <p className="text-[11px] font-medium text-muted-foreground">Judul SEO</p>
                                <LengthMeter length={data.meta_title.trim().length || context.title.trim().length} min={30} max={60} />
                            </div>
                            <div>
                                <p className="text-[11px] font-medium text-muted-foreground">Deskripsi meta</p>
                                <LengthMeter length={data.meta_description.trim().length || context.excerpt.trim().length} min={120} max={156} />
                            </div>
                        </div>
                    </div>

                    {analysisError ? (
                        <p role="status" className="text-xs text-amber-700">Analisis SEO belum dapat dimuat. Perubahan tetap bisa disimpan.</p>
                    ) : null}

                    <div className="grid gap-4 xl:grid-cols-2">
                        <AnalysisList title="Analisis SEO" summary={analysis?.seo ?? null} analyzing={analyzing} />
                        <AnalysisList title="Keterbacaan" summary={analysis?.readability ?? null} analyzing={analyzing} />
                    </div>
                </div>

                <div className="space-y-4">
                    <div className="flex flex-wrap gap-1 rounded-lg border p-1" role="tablist" aria-label="Pengaturan SEO">
                        {TABS.map((item) => (
                            <button
                                key={item.value}
                                type="button"
                                role="tab"
                                aria-selected={tab === item.value}
                                onClick={() => setTab(item.value)}
                                className={`rounded-md px-3 py-1.5 text-xs font-medium ${tab === item.value ? 'bg-muted text-foreground' : 'text-muted-foreground hover:text-foreground'}`}
                            >
                                {item.label}
                            </button>
                        ))}
                    </div>

                    {tab === 'seo' ? (
                        <div className="space-y-4">
                            <div>
                                <div className="mb-1 flex items-center justify-between gap-2">
                                    <label className="block text-sm font-medium" htmlFor="meta_title">Judul SEO</label>
                                    <span className="text-[11px] text-muted-foreground">{data.meta_title.length}/60</span>
                                </div>
                                <input
                                    id="meta_title"
                                    value={data.meta_title}
                                    onChange={(event) => onChange({ meta_title: event.target.value })}
                                    className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2"
                                    placeholder={context.title || 'Judul di hasil pencarian'}
                                />
                                <p className="mt-1 text-xs text-muted-foreground">Kosongkan untuk memakai judul konten.</p>
                            </div>
                            <div>
                                <div className="mb-1 flex items-center justify-between gap-2">
                                    <label className="block text-sm font-medium" htmlFor="meta_description">Deskripsi meta</label>
                                    <span className="text-[11px] text-muted-foreground">{data.meta_description.length}/156</span>
                                </div>
                                <textarea
                                    id="meta_description"
                                    value={data.meta_description}
                                    onChange={(event) => onChange({ meta_description: event.target.value })}
                                    className="min-h-24 w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2"
                                    placeholder={context.excerpt || 'Ringkasan singkat isi halaman'}
                                />
                                <p className="mt-1 text-xs text-muted-foreground">Kosongkan untuk memakai excerpt konten.</p>
                            </div>
                        </div>
                    ) : null}

                    {tab === 'social' ? (
                        <div className="space-y-4">
                            <div className="overflow-hidden rounded-lg border bg-white">
                                <div className="flex aspect-[1.91/1] items-center justify-center bg-muted">
                                    {ogImage ? (
                                        <img src={ogImage} alt="" className="h-full w-full object-cover" />
                                    ) : (
                                        <span className="text-xs text-muted-foreground">Belum ada gambar pratinjau</span>
                                    )}
                                </div>
                                <div className="space-y-1 p-3">
                                    <p className="text-[11px] uppercase tracking-wide text-muted-foreground">{displayUrl.split('/')[0] || 'situs'}</p>
                                    <p className="line-clamp-2 text-sm font-semibold text-foreground">{ogTitle}</p>
                                    <p className="line-clamp-2 text-xs text-muted-foreground">{ogDescription}</p>
                                </div>
                            </div>
                            <div>
                                <div className="mb-1 flex items-center justify-between gap-2">
                                    <label className="block text-sm font-medium" htmlFor="og_title">Judul Open Graph</label>
                                    <span className="text-[11px] text-muted-foreground">{data.og_title.length}/60</span>
                                </div>
                                <input
                                    id="og_title"
                                    value={data.og_title}
                                    onChange={(event) => onChange({ og_title: event.target.value })}
                                    className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2"
                                    placeholder={seoTitle}
                                />
                            </div>
                            <div>
                                <div className="mb-1 flex items-center justify-between gap-2">
                                    <label className="block text-sm font-medium" htmlFor="og_description">Deskripsi Open Graph</label>
                                    <span className="text-[11px] text-muted-foreground">{data.og_description.length}/156</span>
                                </div>
                                <textarea
                                    id="og_description"
                                    value={data.og_description}
                                    onChange={(event) => onChange({ og_description: event.target.value })}
                                    className="min-h-20 w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2"
                                    placeholder={seoDescription}
                                />
                            </div>
                            <ImageField id="og_image" label="Gambar Open Graph" value={data.og_image} media={media} onChange={(value) => onChange({ og_image: value })} />
                            <div className="border-t pt-4">
                                <p className="text-sm font-medium text-foreground">Twitter / X</p>
                                <p className="text-xs text-muted-foreground">Kosongkan agar mengikuti nilai Open Graph: {twitterTitle}</p>
                            </div>
                            <div>
                                <label className="mb-1 block text-sm font-medium" htmlFor="twitter_title">Judul Twitter</label>
                                <input
                                    id="twitter_title"
                                    value={data.twitter_title}
                                    onChange={(event) => onChange({ twitter_title: event.target.value })}
                                    className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2"
                                    placeholder={ogTitle}
                                />
                            </div>
                            <div>
                                <label className="mb-1 block text-sm font-medium" htmlFor="twitter_description">Deskripsi Twitter</label>
                                <textarea
                                    id="twitter_description"
                                    value={data.twitter_description}
                                    onChange={(event) => onChange({ twitter_description: event.target.value })}
                                    className="min-h-20 w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2"
                                    placeholder={ogDescription}
                                />
                            </div>
                            <ImageField id="twitter_image" label="Gambar Twitter" value={data.twitter_image} media={media} onChange={(value) => onChange({ twitter_image: value })} />
                        </div>
                    ) : null}

                    {tab === 'schema' ? (
                        <div className="space-y-4">
                            <div>
                                <label id="schema_type-label" className="mb-1 block text-sm font-medium" htmlFor="schema_type">Tipe skema</label>
                                <SelectField
                                    id="schema_type"
                                    labelId="schema_type-label"
                                    value={data.schema_type}
                                    options={SCHEMA_TYPE_OPTIONS}
                                    onChange={(value) => onChange({ schema_type: value })}
                                    placeholder="Otomatis (WebPage / Article)"
                                />
                                <p className="mt-1 text-xs text-muted-foreground">Dipakai untuk JSON-LD schema.org di halaman publik.</p>
                            </div>
                            <div>
                                <label className="mb-1 block text-sm font-medium" htmlFor="breadcrumb_title">Judul breadcrumb</label>
                                <input
                                    id="breadcrumb_title"
                                    value={data.breadcrumb_title}
                                    onChange={(event) => onChange({ breadcrumb_title: event.target.value })}
                                    className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2"
                                    placeholder={context.title || 'Judul konten'}
                                />
                            </div>
                            <label className="flex items-start gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    className="mt-0.5"
                                    checked={data.cornerstone}
                                    onChange={(event) => onChange({ cornerstone: event.target.checked })}
                                />
                                <span>
                                    <span className="font-medium text-foreground">Konten pilar (cornerstone)</span>
                                    <span className="block text-xs text-muted-foreground">Tandai sebagai konten utama yang ingin diprioritaskan.</span>
                                </span>
                            </label>
                        </div>
                    ) : null}

                    {tab === 'advanced' ? (
                        <div className="space-y-4">
                            <div>
                                <label className="mb-1 block text-sm font-medium" htmlFor="canonical_url">Canonical URL</label>
                                <input
                                    id="canonical_url"
                                    value={data.canonical_url}
                                    onChange={(event) => onChange({ canonical_url: event.target.value })}
                                    className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2"
                                    placeholder={previewUrl}
                                />
                            </div>
                            <div className="space-y-2 rounded-lg border p-3">
                                <p className="text-sm font-medium text-foreground">Robots</p>
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        className="mt-0.5"
                                        checked={data.noindex}
                                        onChange={(event) => onChange({ noindex: event.target.checked })}
                                    />
                                    <span>
                                        <span>Noindex</span>
                                        <span className="block text-xs text-muted-foreground">Jangan tampilkan halaman ini di hasil pencarian.</span>
                                    </span>
                                </label>
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        className="mt-0.5"
                                        checked={data.robots_nofollow}
                                        onChange={(event) => onChange({ robots_nofollow: event.target.checked })}
                                    />
                                    <span>
                                        <span>Nofollow</span>
                                        <span className="block text-xs text-muted-foreground">Minta mesin pencari tidak mengikuti tautan di halaman.</span>
                                    </span>
                                </label>
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        className="mt-0.5"
                                        checked={data.robots_advanced.noarchive}
                                        onChange={(event) => onChange({ robots_advanced: { ...data.robots_advanced, noarchive: event.target.checked } })}
                                    />
                                    <span>Noarchive</span>
                                </label>
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        className="mt-0.5"
                                        checked={data.robots_advanced.nosnippet}
                                        onChange={(event) => onChange({ robots_advanced: { ...data.robots_advanced, nosnippet: event.target.checked } })}
                                    />
                                    <span>Nosnippet</span>
                                </label>
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        className="mt-0.5"
                                        checked={data.robots_advanced.noimageindex}
                                        onChange={(event) => onChange({ robots_advanced: { ...data.robots_advanced, noimageindex: event.target.checked } })}
                                    />
                                    <span>Noimageindex</span>
                                </label>
                                <p className="pt-1 font-mono text-[11px] text-muted-foreground">{robotsParts.join(',')}</p>
                            </div>
                        </div>
                    ) : null}
                </div>
            </div>
        </section>
    );
}

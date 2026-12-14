import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type Props = PageProps<{
    settings: {
        google_analytics_id: string;
        google_tag_manager_id: string;
        google_search_console_verification: string;
        meta_pixel_id: string;
        google_oauth_client_id: string;
        google_oauth_client_secret: string;
    };
    status: {
        analytics: boolean;
        tagManager: boolean;
        searchConsole: boolean;
        metaPixel: boolean;
        googleOAuth: boolean;
    };
}>;

function StatusBadge({ active }: { active: boolean }) {
    return (
        <span className={`inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ${active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>
            {active ? 'Terhubung' : 'Belum diatur'}
        </span>
    );
}

export default function SiteKitIndex({ settings, status }: Props) {
    const form = useForm(settings);

    function submit(e: FormEvent) {
        e.preventDefault();
        form.put('/admin/site-kit');
    }

    const cards = [
        { label: 'Google Analytics 4', active: status.analytics, value: settings.google_analytics_id || '—' },
        { label: 'Google Tag Manager', active: status.tagManager, value: settings.google_tag_manager_id || '—' },
        { label: 'Search Console', active: status.searchConsole, value: settings.google_search_console_verification ? 'Meta tag terpasang' : '—' },
        { label: 'Meta Pixel', active: status.metaPixel, value: settings.meta_pixel_id || '—' },
    ];

    return (
        <AppLayout title="Site Kit">
            <Head title="Site Kit" />
            <PageHeader title="Site Kit" description="Integrasi pelacakan dan verifikasi situs (gaya Site Kit)." />

            <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {cards.map((card) => (
                    <div key={card.label} className="rounded-lg border bg-background p-4">
                        <div className="flex items-start justify-between gap-3">
                            <p className="text-sm font-medium text-foreground">{card.label}</p>
                            <StatusBadge active={card.active} />
                        </div>
                        <p className="mt-3 truncate text-xs text-muted-foreground">{card.value}</p>
                    </div>
                ))}
            </div>

            <div className="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p className="font-medium">Metrik Google live (Analytics/Search Console)</p>
                <p className="mt-1 text-amber-800">Tag/verifikasi aktif dari halaman ini. Penarikan metrik live butuh OAuth Google Cloud (Client ID/Secret) — fondasi koneksi disediakan di bawah.</p>
            </div>

            <form onSubmit={submit} className="max-w-3xl space-y-6 rounded-lg border bg-background p-6">
                <section className="space-y-4">
                    <div>
                        <h2 className="text-sm font-semibold text-foreground">Pemasangan Tag</h2>
                        <p className="text-xs text-muted-foreground">Kode disuntik otomatis ke layout frontend publik.</p>
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="google_analytics_id">Google Analytics 4 Measurement ID</label>
                        <input id="google_analytics_id" value={form.data.google_analytics_id} onChange={(e) => form.setData('google_analytics_id', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="G-XXXXXXXXXX" />
                        {form.errors.google_analytics_id && <p className="mt-1 text-xs text-red-600">{form.errors.google_analytics_id}</p>}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="google_tag_manager_id">Google Tag Manager ID</label>
                        <input id="google_tag_manager_id" value={form.data.google_tag_manager_id} onChange={(e) => form.setData('google_tag_manager_id', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="GTM-XXXXXXX" />
                        {form.errors.google_tag_manager_id && <p className="mt-1 text-xs text-red-600">{form.errors.google_tag_manager_id}</p>}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="google_search_console_verification">Search Console (nilai meta content verifikasi)</label>
                        <input id="google_search_console_verification" value={form.data.google_search_console_verification} onChange={(e) => form.setData('google_search_console_verification', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="kode verifikasi" />
                        {form.errors.google_search_console_verification && <p className="mt-1 text-xs text-red-600">{form.errors.google_search_console_verification}</p>}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="meta_pixel_id">Meta Pixel ID</label>
                        <input id="meta_pixel_id" value={form.data.meta_pixel_id} onChange={(e) => form.setData('meta_pixel_id', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="1234567890" />
                        {form.errors.meta_pixel_id && <p className="mt-1 text-xs text-red-600">{form.errors.meta_pixel_id}</p>}
                    </div>
                </section>

                <section className="space-y-4 border-t pt-6">
                    <div>
                        <h2 className="text-sm font-semibold text-foreground">Koneksi Google OAuth (opsional, metrik live)</h2>
                        <p className="text-xs text-muted-foreground">Client ID/Secret dari Google Cloud Console (fondasi untuk tarik metrik).</p>
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="google_oauth_client_id">OAuth Client ID</label>
                        <input id="google_oauth_client_id" value={form.data.google_oauth_client_id} onChange={(e) => form.setData('google_oauth_client_id', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="google_oauth_client_secret">OAuth Client Secret</label>
                        <input id="google_oauth_client_secret" type="password" value={form.data.google_oauth_client_secret} onChange={(e) => form.setData('google_oauth_client_secret', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                    </div>
                    <div className="flex items-center gap-2 text-xs text-muted-foreground">
                        <span>Status OAuth:</span>
                        <StatusBadge active={status.googleOAuth} />
                    </div>
                </section>

                <button type="submit" disabled={form.processing} className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">Simpan</button>
            </form>
        </AppLayout>
    );
}

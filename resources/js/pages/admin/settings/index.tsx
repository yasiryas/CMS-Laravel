import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type Props = PageProps<{
    settings: {
        site_name: string;
        tagline: string;
        timezone: string;
        locale: string;
        contact_email: string;
        theme_primary_color: string;
        theme_background_color: string;
        theme_surface_color: string;
        theme_background_image_url: string;
    };
}>;

export default function SettingsIndex({ settings }: Props) {
    const form = useForm(settings);

    function submit(e: FormEvent) {
        e.preventDefault();
        form.put('/admin/settings');
    }

    return (
        <AppLayout title="Pengaturan">
            <Head title="Pengaturan" />
            <PageHeader title="Pengaturan" description="Konfigurasi dasar situs." />

            <form onSubmit={submit} className="max-w-2xl space-y-4 rounded-lg border bg-background p-6">
                <div>
                    <label className="mb-1 block text-sm font-medium" htmlFor="site_name">Nama situs</label>
                    <input id="site_name" value={form.data.site_name} onChange={(e) => form.setData('site_name', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" required />
                </div>
                <div>
                    <label className="mb-1 block text-sm font-medium" htmlFor="tagline">Tagline</label>
                    <input id="tagline" value={form.data.tagline} onChange={(e) => form.setData('tagline', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                </div>
                <div>
                    <label className="mb-1 block text-sm font-medium" htmlFor="timezone">Zona waktu</label>
                    <input id="timezone" value={form.data.timezone} onChange={(e) => form.setData('timezone', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                </div>
                <div>
                    <label className="mb-1 block text-sm font-medium" htmlFor="locale">Bahasa</label>
                    <input id="locale" value={form.data.locale} onChange={(e) => form.setData('locale', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                </div>
                <div>
                    <label className="mb-1 block text-sm font-medium" htmlFor="contact_email">Email kontak</label>
                    <input id="contact_email" type="email" value={form.data.contact_email} onChange={(e) => form.setData('contact_email', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                </div>

                <div className="border-t pt-4">
                    <p className="text-sm font-semibold text-foreground">Tampilan (fleksibel)</p>
                    <p className="mt-1 text-xs text-muted-foreground">Ganti warna/background frontend tanpa ubah kode.</p>
                </div>
                <div className="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="theme_primary_color">Warna utama</label>
                        <div className="flex gap-2">
                            <input type="color" value={form.data.theme_primary_color || '#007972'} onChange={(e) => form.setData('theme_primary_color', e.target.value)} className="h-10 w-12 rounded border p-1" />
                            <input id="theme_primary_color" value={form.data.theme_primary_color} onChange={(e) => form.setData('theme_primary_color', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="#007972" />
                        </div>
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="theme_background_color">Warna background</label>
                        <div className="flex gap-2">
                            <input type="color" value={form.data.theme_background_color || '#f4f9f9'} onChange={(e) => form.setData('theme_background_color', e.target.value)} className="h-10 w-12 rounded border p-1" />
                            <input id="theme_background_color" value={form.data.theme_background_color} onChange={(e) => form.setData('theme_background_color', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="#f4f9f9" />
                        </div>
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="theme_surface_color">Warna permukaan</label>
                        <div className="flex gap-2">
                            <input type="color" value={form.data.theme_surface_color || '#ffffff'} onChange={(e) => form.setData('theme_surface_color', e.target.value)} className="h-10 w-12 rounded border p-1" />
                            <input id="theme_surface_color" value={form.data.theme_surface_color} onChange={(e) => form.setData('theme_surface_color', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="#ffffff" />
                        </div>
                    </div>
                </div>
                <div>
                    <label className="mb-1 block text-sm font-medium" htmlFor="theme_background_image_url">URL gambar background (opsional)</label>
                    <input id="theme_background_image_url" value={form.data.theme_background_image_url} onChange={(e) => form.setData('theme_background_image_url', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="https://... atau /storage/..." />
                    <p className="mt-1 text-xs text-muted-foreground">Kosongkan untuk tanpa gambar.</p>
                </div>
                <button type="submit" disabled={form.processing} className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">Simpan</button>
            </form>
        </AppLayout>
    );
}

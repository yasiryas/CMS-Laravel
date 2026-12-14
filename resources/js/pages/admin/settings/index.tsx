import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type Props = PageProps<{ settings: { site_name: string; tagline: string; timezone: string; locale: string; contact_email: string } }>;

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
                <button type="submit" disabled={form.processing} className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">Simpan</button>
            </form>
        </AppLayout>
    );
}

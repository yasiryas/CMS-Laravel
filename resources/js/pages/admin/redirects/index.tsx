import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import SelectField from '@/components/admin/select-field';
import type { PageProps } from '@/types';

type Row = { id: number; from_path: string; to_path: string; status_code: number; hits: number; is_active: boolean };
type Props = PageProps<{ redirects: { data: Row[] } }>;

export default function RedirectIndex({ redirects }: Props) {
    const form = useForm({ from_path: '', to_path: '', status_code: 301, is_active: true as boolean });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/admin/redirects', { onSuccess: () => form.reset('from_path', 'to_path') });
    }

    return (
        <AppLayout title="Redirect">
            <Head title="Redirect" />
            <PageHeader title="Redirect" description="Kelola pengalihan URL (301/302)." />

            <div className="grid gap-6 xl:grid-cols-[360px_minmax(0,1fr)]">
                <form onSubmit={submit} className="space-y-4 rounded-lg border bg-background p-5">
                    <p className="text-sm font-medium">Redirect baru</p>
                    <div>
                        <label className="mb-1 block text-sm font-medium">Dari path</label>
                        <input value={form.data.from_path} onChange={(e) => form.setData('from_path', e.target.value)} placeholder="/lama" className="w-full rounded-md border px-3 py-2 text-sm" required />
                        {form.errors.from_path ? <p className="mt-1 text-xs text-red-600">{form.errors.from_path}</p> : null}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium">Ke path/URL</label>
                        <input value={form.data.to_path} onChange={(e) => form.setData('to_path', e.target.value)} placeholder="/baru" className="w-full rounded-md border px-3 py-2 text-sm" required />
                    </div>
                    <div>
                        <label id="redirect-status-label" className="mb-1 block text-sm font-medium" htmlFor="redirect-status">Kode</label>
                        <SelectField
                            id="redirect-status"
                            labelId="redirect-status-label"
                            value={form.data.status_code}
                            options={[
                                { value: 301, label: '301 Permanen' },
                                { value: 302, label: '302 Sementara' },
                            ]}
                            onChange={(value) => form.setData('status_code', Number(value))}
                        />
                    </div>
                    <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} /> Aktif</label>
                    <button type="submit" disabled={form.processing} className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">Simpan</button>
                </form>

                <div className="overflow-x-auto rounded-lg border bg-background">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Dari</th>
                                <th className="px-4 py-3 font-medium">Ke</th>
                                <th className="px-4 py-3 font-medium">Kode</th>
                                <th className="px-4 py-3 font-medium">Hits</th>
                                <th className="px-4 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {redirects.data.map((row) => (
                                <tr key={row.id} className="border-b last:border-0">
                                    <td className="px-4 py-3">{row.from_path}</td>
                                    <td className="px-4 py-3 text-muted-foreground">{row.to_path}</td>
                                    <td className="px-4 py-3">{row.status_code}</td>
                                    <td className="px-4 py-3 text-muted-foreground">{row.hits}</td>
                                    <td className="px-4 py-3">
                                        <button type="button" className="text-red-600 underline underline-offset-4" onClick={() => { if (confirm('Hapus redirect ini?')) router.delete(`/admin/redirects/${row.id}`); }}>Hapus</button>
                                    </td>
                                </tr>
                            ))}
                            {redirects.data.length === 0 ? <tr><td className="px-4 py-8 text-center text-muted-foreground" colSpan={5}>Belum ada redirect.</td></tr> : null}
                        </tbody>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}

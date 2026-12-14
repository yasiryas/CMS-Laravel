import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type EntryRow = { id: number; title: string; slug: string; status: string; status_label: string; type?: string; type_handle?: string; author?: string; updated_at: string | null };
type Props = PageProps<{ entries: { data: EntryRow[]; links: { url: string | null; label: string; active: boolean }[] }; filters: { type?: string }; contentTypes: { id: number; name: string; handle: string }[] }>;

export default function EntriesIndex({ entries, filters, contentTypes }: Props) {
    const { auth } = usePage<PageProps>().props;
    const can = (p: string) => auth.user?.permissions?.includes(p);
    const activeType = contentTypes.find((t) => t.handle === filters.type);
    const createHref = activeType ? `/admin/entries/create?type=${activeType.handle}` : '/admin/entries/create';

    return (
        <AppLayout title={activeType?.name ?? 'Konten'}>
            <Head title={activeType?.name ?? 'Konten'} />
            <div className="flex items-center justify-between gap-4">
                <PageHeader title={activeType?.name ?? 'Konten'} description="Kelola konten situs." />
                <div className="flex gap-3">
                    <Link href="/admin/entries/trash" className="inline-flex rounded-md border px-4 py-2 text-sm font-medium">Tempat sampah</Link>
                    {can('entries.create') ? <Link href={createHref} className="inline-flex rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">Tambah</Link> : null}
                </div>
            </div>

            <div className="overflow-x-auto rounded-lg border bg-background">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left">
                        <tr>
                            <th className="px-4 py-3 font-medium">Judul</th>
                            <th className="px-4 py-3 font-medium">Status</th>
                            <th className="px-4 py-3 font-medium">Tipe</th>
                            <th className="px-4 py-3 font-medium">Penulis</th>
                            <th className="px-4 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {entries.data.map((entry) => (
                            <tr key={entry.id} className="border-b last:border-0">
                                <td className="px-4 py-3">
                                    <div className="font-medium">{entry.title}</div>
                                    <div className="text-xs text-muted-foreground">/{entry.slug}</div>
                                </td>
                                <td className="px-4 py-3">{entry.status_label}</td>
                                <td className="px-4 py-3 text-muted-foreground">{entry.type}</td>
                                <td className="px-4 py-3 text-muted-foreground">{entry.author ?? '-'}</td>
                                <td className="px-4 py-3">
                                    <div className="flex gap-3">
                                        {can('entries.update') ? <Link href={`/admin/entries/${entry.id}/edit`} className="underline underline-offset-4">Edit</Link> : null}
                                        {can('entries.delete') ? <button type="button" className="text-red-600 underline underline-offset-4" onClick={() => { if (confirm('Pindahkan ke tempat sampah?')) router.delete(`/admin/entries/${entry.id}`); }}>Hapus</button> : null}
                                    </div>
                                </td>
                            </tr>
                        ))}
                        {entries.data.length === 0 ? <tr><td className="px-4 py-8 text-center text-muted-foreground" colSpan={5}>Belum ada konten.</td></tr> : null}
                    </tbody>
                </table>
            </div>
        </AppLayout>
    );
}

import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type EntryRow = { id: number; title: string; type?: string; author?: string; deleted_at: string | null };
type Props = PageProps<{ entries: { data: EntryRow[] } }>;

export default function EntriesTrash({ entries }: Props) {
    return (
        <AppLayout title="Tempat Sampah">
            <Head title="Tempat Sampah" />
            <div className="flex items-center justify-between gap-4">
                <PageHeader title="Tempat sampah" description="Pulihkan atau hapus permanen konten." />
                <Link href="/admin/entries" className="inline-flex rounded-md border px-4 py-2 text-sm font-medium">Kembali</Link>
            </div>
            <div className="overflow-x-auto rounded-lg border bg-background">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left">
                        <tr>
                            <th className="px-4 py-3 font-medium">Judul</th>
                            <th className="px-4 py-3 font-medium">Tipe</th>
                            <th className="px-4 py-3 font-medium">Penulis</th>
                            <th className="px-4 py-3 font-medium">Dihapus</th>
                            <th className="px-4 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {entries.data.map((entry) => (
                            <tr key={entry.id} className="border-b last:border-0">
                                <td className="px-4 py-3 font-medium">{entry.title}</td>
                                <td className="px-4 py-3 text-muted-foreground">{entry.type ?? '-'}</td>
                                <td className="px-4 py-3 text-muted-foreground">{entry.author ?? '-'}</td>
                                <td className="px-4 py-3 text-muted-foreground">{entry.deleted_at ?? '-'}</td>
                                <td className="px-4 py-3">
                                    <div className="flex gap-3">
                                        <button type="button" className="underline underline-offset-4" onClick={() => router.post(`/admin/entries/${entry.id}/restore`)}>Pulihkan</button>
                                        <button type="button" className="text-red-600 underline underline-offset-4" onClick={() => { if (confirm('Hapus permanen?')) router.delete(`/admin/entries/${entry.id}/force-delete`); }}>Hapus permanen</button>
                                    </div>
                                </td>
                            </tr>
                        ))}
                        {entries.data.length === 0 ? <tr><td className="px-4 py-8 text-center text-muted-foreground" colSpan={5}>Tempat sampah kosong.</td></tr> : null}
                    </tbody>
                </table>
            </div>
        </AppLayout>
    );
}

import { Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type MenuRow = { id: number; name: string; handle: string; location?: string | null; items_count: number };
type Props = PageProps<{ menus: MenuRow[] }>;

function locationLabel(menu: MenuRow) {
    const location = (menu.location || menu.handle || '').toLowerCase();

    if (location === 'header') return 'Header';
    if (location === 'footer') return 'Footer';

    return menu.location || menu.handle || 'Belum ditentukan';
}

export default function MenusIndex({ menus }: Props) {
    const { auth } = usePage<PageProps>().props;
    const can = auth.user?.permissions?.includes('settings.manage');
    const form = useForm({ name: '', handle: '', location: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/admin/menus', { onSuccess: () => form.reset() });
    }

    return (
        <AppLayout title="Menu">
            <Head title="Menu" />
            <PageHeader title="Menu" description="Kelola navigasi situs (header/footer)." />

            <div className="grid gap-6 xl:grid-cols-[320px_minmax(0,1fr)]">
                {can ? (
                    <form onSubmit={submit} className="space-y-4 rounded-lg border bg-background p-5">
                        <p className="text-sm font-medium">Menu baru</p>
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="name">Nama</label>
                            <input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" required />
                            {form.errors.name ? <p className="mt-1 text-xs text-red-600">{form.errors.name}</p> : null}
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="handle">Handle</label>
                            <input id="handle" value={form.data.handle} onChange={(e) => form.setData('handle', e.target.value)} placeholder="header / footer" className="w-full rounded-md border px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="location">Lokasi</label>
                            <input id="location" value={form.data.location} onChange={(e) => form.setData('location', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                        </div>
                        <button type="submit" disabled={form.processing} className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">Simpan</button>
                    </form>
                ) : null}

                <div className="overflow-x-auto rounded-lg border bg-background">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Nama</th>
                                <th className="px-4 py-3 font-medium">Handle</th>
                                <th className="px-4 py-3 font-medium">Lokasi</th>
                                <th className="px-4 py-3 font-medium">Item</th>
                                <th className="px-4 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {menus.map((menu) => (
                                <tr key={menu.id} className="border-b last:border-0">
                                    <td className="px-4 py-3 font-medium">{menu.name}</td>
                                    <td className="px-4 py-3 text-muted-foreground">{menu.handle}</td>
                                    <td className="px-4 py-3">
                                        <span className="inline-flex rounded-md border bg-muted/40 px-2 py-1 text-xs font-medium">
                                            {locationLabel(menu)}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">{menu.items_count}</td>
                                    <td className="px-4 py-3">
                                        {can ? <Link href={`/admin/menus/${menu.id}/edit`} className="underline underline-offset-4">Kelola</Link> : null}
                                    </td>
                                </tr>
                            ))}
                            {menus.length === 0 ? <tr><td className="px-4 py-8 text-center text-muted-foreground" colSpan={5}>Belum ada menu.</td></tr> : null}
                        </tbody>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}

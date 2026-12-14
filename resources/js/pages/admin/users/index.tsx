import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type UserRow = {
    id: number;
    name: string;
    email: string;
    roles: string[];
    created_at: string | null;
};

type Props = PageProps<{
    users: {
        data: UserRow[];
        links: { url: string | null; label: string; active: boolean }[];
    };
}>;

export default function UsersIndex({ users }: Props) {
    const { auth } = usePage<PageProps>().props;
    const can = (p: string) => auth.user?.permissions?.includes(p);

    return (
        <AppLayout title="Pengguna">
            <Head title="Pengguna" />
            <div className="flex items-center justify-between gap-4">
                <PageHeader title="Pengguna" description="Kelola akun dan peran pengguna." />
                {can('users.create') ? (
                    <Link href="/admin/users/create" className="inline-flex rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                        Tambah pengguna
                    </Link>
                ) : null}
            </div>

            <div className="overflow-x-auto rounded-lg border bg-background">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left">
                        <tr>
                            <th className="px-4 py-3 font-medium">Nama</th>
                            <th className="px-4 py-3 font-medium">Email</th>
                            <th className="px-4 py-3 font-medium">Peran</th>
                            <th className="px-4 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {users.data.map((user) => (
                            <tr key={user.id} className="border-b last:border-0">
                                <td className="px-4 py-3">{user.name}</td>
                                <td className="px-4 py-3 text-muted-foreground">{user.email}</td>
                                <td className="px-4 py-3">{user.roles.join(', ') || '-'}</td>
                                <td className="px-4 py-3">
                                    <div className="flex gap-3">
                                        {can('users.update') ? <Link href={`/admin/users/${user.id}/edit`} className="underline underline-offset-4">Edit</Link> : null}
                                        {can('users.delete') ? (
                                            <button
                                                type="button"
                                                className="text-red-600 underline underline-offset-4"
                                                onClick={() => {
                                                    if (confirm('Hapus pengguna ini?')) router.delete(`/admin/users/${user.id}`);
                                                }}
                                            >
                                                Hapus
                                            </button>
                                        ) : null}
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex flex-wrap gap-2">
                {users.links.map((link, i) => (
                    link.url ? (
                        <Link key={i} href={link.url} className={`rounded-md border px-3 py-1.5 text-sm ${link.active ? 'bg-primary text-primary-foreground' : 'bg-background'}`} dangerouslySetInnerHTML={{ __html: link.label }} />
                    ) : (
                        <span key={i} className="rounded-md border px-3 py-1.5 text-sm text-muted-foreground" dangerouslySetInnerHTML={{ __html: link.label }} />
                    )
                ))}
            </div>
        </AppLayout>
    );
}

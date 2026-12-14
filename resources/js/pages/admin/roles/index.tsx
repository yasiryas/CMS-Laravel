import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type RoleRow = { id: number; name: string; users_count: number; permissions_count: number };
type Props = PageProps<{ roles: RoleRow[] }>;

export default function RolesIndex({ roles }: Props) {
    const { auth } = usePage<PageProps>().props;
    const can = (p: string) => auth.user?.permissions?.includes(p);

    return (
        <AppLayout title="Peran">
            <Head title="Peran" />
            <PageHeader title="Peran" description="Kelola peran dan izin." />
            <div className="overflow-x-auto rounded-lg border bg-background">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left">
                        <tr>
                            <th className="px-4 py-3 font-medium">Nama</th>
                            <th className="px-4 py-3 font-medium">Pengguna</th>
                            <th className="px-4 py-3 font-medium">Izin</th>
                            <th className="px-4 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {roles.map((role) => (
                            <tr key={role.id} className="border-b last:border-0">
                                <td className="px-4 py-3">{role.name}</td>
                                <td className="px-4 py-3 text-muted-foreground">{role.users_count}</td>
                                <td className="px-4 py-3 text-muted-foreground">{role.permissions_count}</td>
                                <td className="px-4 py-3">
                                    {can('roles.update') ? <Link href={`/admin/roles/${role.id}/edit`} className="underline underline-offset-4">Edit</Link> : null}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </AppLayout>
    );
}

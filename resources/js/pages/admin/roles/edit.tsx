import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type Props = PageProps<{
    role: { id: number; name: string; permissions: string[] };
    permissions: string[];
}>;

export default function RoleEdit({ role, permissions }: Props) {
    const form = useForm({ permissions: role.permissions as string[] });

    function toggle(permission: string) {
        form.setData('permissions', form.data.permissions.includes(permission)
            ? form.data.permissions.filter((p) => p !== permission)
            : [...form.data.permissions, permission]);
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        form.put(`/admin/roles/${role.id}`);
    }

    return (
        <AppLayout title="Edit Peran">
            <Head title="Edit Peran" />
            <PageHeader title={`Edit peran: ${role.name}`} description="Atur izin untuk peran ini." />
            <form onSubmit={submit} className="max-w-3xl space-y-4 rounded-lg border bg-background p-6">
                <div className="grid gap-2 sm:grid-cols-2">
                    {permissions.map((permission) => (
                        <label key={permission} className="flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={form.data.permissions.includes(permission)} onChange={() => toggle(permission)} />
                            {permission}
                        </label>
                    ))}
                </div>
                {form.errors.permissions ? <p className="text-sm text-red-600">{form.errors.permissions}</p> : null}
                <div className="flex gap-3">
                    <button type="submit" disabled={form.processing} className="inline-flex rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">Simpan</button>
                    <Link href="/admin/roles" className="inline-flex rounded-md border px-4 py-2 text-sm font-medium">Batal</Link>
                </div>
            </form>
        </AppLayout>
    );
}

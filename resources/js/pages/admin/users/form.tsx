import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type Props = PageProps<{
    user: { id: number; name: string; email: string; roles: string[] } | null;
    roles: string[];
}>;

export default function UserForm({ user, roles }: Props) {
    const isEdit = !!user;
    const form = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        password: '',
        password_confirmation: '',
        roles: user?.roles ?? [] as string[],
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        if (isEdit) form.put(`/admin/users/${user.id}`);
        else form.post('/admin/users');
    }

    function toggleRole(role: string) {
        form.setData('roles', form.data.roles.includes(role) ? form.data.roles.filter((r) => r !== role) : [...form.data.roles, role]);
    }

    return (
        <AppLayout title={isEdit ? 'Edit Pengguna' : 'Tambah Pengguna'}>
            <Head title={isEdit ? 'Edit Pengguna' : 'Tambah Pengguna'} />
            <PageHeader title={isEdit ? 'Edit pengguna' : 'Tambah pengguna'} description="Isi data akun dan peran." />

            <form onSubmit={submit} className="max-w-2xl space-y-4 rounded-lg border bg-background p-6">
                <div>
                    <label className="mb-1 block text-sm font-medium" htmlFor="name">Nama</label>
                    <input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required />
                    {form.errors.name ? <p className="mt-1 text-sm text-red-600">{form.errors.name}</p> : null}
                </div>
                <div>
                    <label className="mb-1 block text-sm font-medium" htmlFor="email">Email</label>
                    <input id="email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required />
                    {form.errors.email ? <p className="mt-1 text-sm text-red-600">{form.errors.email}</p> : null}
                </div>
                <div>
                    <label className="mb-1 block text-sm font-medium" htmlFor="password">Password {isEdit ? '(kosongkan jika tidak diubah)' : ''}</label>
                    <input id="password" type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required={!isEdit} />
                    {form.errors.password ? <p className="mt-1 text-sm text-red-600">{form.errors.password}</p> : null}
                </div>
                <div>
                    <label className="mb-1 block text-sm font-medium" htmlFor="password_confirmation">Konfirmasi password</label>
                    <input id="password_confirmation" type="password" value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" />
                </div>
                <div>
                    <p className="mb-2 text-sm font-medium">Peran</p>
                    <div className="space-y-2">
                        {roles.map((role) => (
                            <label key={role} className="flex items-center gap-2 text-sm">
                                <input type="checkbox" checked={form.data.roles.includes(role)} onChange={() => toggleRole(role)} />
                                {role}
                            </label>
                        ))}
                    </div>
                    {form.errors.roles ? <p className="mt-1 text-sm text-red-600">{form.errors.roles}</p> : null}
                </div>
                <div className="flex gap-3">
                    <button type="submit" disabled={form.processing} className="inline-flex rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">
                        Simpan
                    </button>
                    <Link href="/admin/users" className="inline-flex rounded-md border px-4 py-2 text-sm font-medium">Batal</Link>
                </div>
            </form>
        </AppLayout>
    );
}

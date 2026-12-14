import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type Props = { token: string; email: string };

export default function ResetPassword({ token, email }: Props) {
    const form = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/reset-password');
    }

    return (
        <>
            <Head title="Reset Password" />
            <div className="flex min-h-screen items-center justify-center bg-muted/40 px-4">
                <div className="w-full max-w-sm rounded-lg border bg-background p-6">
                    <h1 className="text-xl font-semibold tracking-tight">Reset password</h1>
                    <form onSubmit={submit} className="mt-6 space-y-4">
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="email">Email</label>
                            <input id="email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required />
                            {form.errors.email ? <p className="mt-1 text-sm text-red-600">{form.errors.email}</p> : null}
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="password">Password baru</label>
                            <input id="password" type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required />
                            {form.errors.password ? <p className="mt-1 text-sm text-red-600">{form.errors.password}</p> : null}
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="password_confirmation">Konfirmasi password</label>
                            <input id="password_confirmation" type="password" value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required />
                        </div>
                        <button type="submit" disabled={form.processing} className="inline-flex w-full items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">
                            Simpan password
                        </button>
                    </form>
                </div>
            </div>
        </>
    );
}

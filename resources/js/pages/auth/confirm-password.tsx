import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function ConfirmPassword() {
    const form = useForm({ password: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/user/confirm-password');
    }

    return (
        <>
            <Head title="Konfirmasi Password" />
            <div className="flex min-h-screen items-center justify-center bg-muted/40 px-4">
                <div className="w-full max-w-sm rounded-lg border bg-background p-6">
                    <h1 className="text-xl font-semibold tracking-tight">Konfirmasi password</h1>
                    <form onSubmit={submit} className="mt-6 space-y-4">
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="password">Password</label>
                            <input id="password" type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required />
                            {form.errors.password ? <p className="mt-1 text-sm text-red-600">{form.errors.password}</p> : null}
                        </div>
                        <button type="submit" disabled={form.processing} className="inline-flex w-full items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">
                            Konfirmasi
                        </button>
                    </form>
                </div>
            </div>
        </>
    );
}

import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function ForgotPassword() {
    const form = useForm({ email: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/forgot-password');
    }

    return (
        <>
            <Head title="Lupa Password" />
            <div className="flex min-h-screen items-center justify-center bg-muted/40 px-4">
                <div className="w-full max-w-sm rounded-lg border bg-background p-6">
                    <h1 className="text-xl font-semibold tracking-tight">Lupa password</h1>
                    <p className="mt-2 text-sm text-muted-foreground">Kirim tautan reset ke email Anda.</p>
                    {form.recentlySuccessful ? <p className="mt-4 text-sm text-foreground">Tautan reset dikirim jika email terdaftar.</p> : null}
                    <form onSubmit={submit} className="mt-6 space-y-4">
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="email">Email</label>
                            <input id="email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required />
                            {form.errors.email ? <p className="mt-1 text-sm text-red-600">{form.errors.email}</p> : null}
                        </div>
                        <button type="submit" disabled={form.processing} className="inline-flex w-full items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">
                            Kirim tautan reset
                        </button>
                    </form>
                    <Link href="/login" className="mt-4 inline-flex text-sm text-muted-foreground underline underline-offset-4">Kembali ke login</Link>
                </div>
            </div>
        </>
    );
}

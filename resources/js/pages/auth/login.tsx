import { Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type { PageProps } from '@/types';

export default function Login() {
    const { flash } = usePage<PageProps & { flash: { status?: string | null } }>().props;
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/login');
    }

    return (
        <>
            <Head title="Masuk" />
            <div className="flex min-h-screen items-center justify-center bg-muted/40 px-4">
                <div className="w-full max-w-sm rounded-lg border bg-background p-6">
                    <h1 className="text-xl font-semibold tracking-tight">Masuk</h1>
                    <p className="mt-2 text-sm text-muted-foreground">Masuk ke panel admin CMS Laravel.</p>

                    {flash?.status ? <p className="mt-4 text-sm text-foreground">{flash.status}</p> : null}

                    <form onSubmit={submit} className="mt-6 space-y-4">
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="email">Email</label>
                            <input id="email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required />
                            {form.errors.email ? <p className="mt-1 text-sm text-red-600">{form.errors.email}</p> : null}
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium" htmlFor="password">Password</label>
                            <input id="password" type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm outline-none ring-ring focus:ring-2" required />
                            {form.errors.password ? <p className="mt-1 text-sm text-red-600">{form.errors.password}</p> : null}
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} />
                            Ingat saya
                        </label>
                        <button type="submit" disabled={form.processing} className="inline-flex w-full items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">
                            Masuk
                        </button>
                    </form>

                    <Link href="/forgot-password" className="mt-4 inline-flex text-sm text-muted-foreground underline underline-offset-4">
                        Lupa password?
                    </Link>
                </div>
            </div>
        </>
    );
}

import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function VerifyEmail() {
    const form = useForm({});

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/email/verification-notification');
    }

    return (
        <>
            <Head title="Verifikasi Email" />
            <div className="flex min-h-screen items-center justify-center bg-muted/40 px-4">
                <div className="w-full max-w-sm rounded-lg border bg-background p-6">
                    <h1 className="text-xl font-semibold tracking-tight">Verifikasi email</h1>
                    <p className="mt-2 text-sm text-muted-foreground">Cek email Anda untuk tautan verifikasi.</p>
                    {form.recentlySuccessful ? <p className="mt-4 text-sm text-foreground">Tautan verifikasi baru dikirim.</p> : null}
                    <form onSubmit={submit} className="mt-6 space-y-3">
                        <button type="submit" disabled={form.processing} className="inline-flex w-full items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">
                            Kirim ulang email verifikasi
                        </button>
                    </form>
                    <Link href="/logout" method="post" as="button" className="mt-4 text-sm text-muted-foreground underline underline-offset-4">Keluar</Link>
                </div>
            </div>
        </>
    );
}

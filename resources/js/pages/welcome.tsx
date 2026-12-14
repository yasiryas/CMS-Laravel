import { Head, Link, usePage } from '@inertiajs/react';
import type { PageProps } from '@/types';

export default function Welcome() {
    const { appName, auth } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Beranda" />
            <div className="flex min-h-screen flex-col bg-background">
                <header className="flex h-14 items-center justify-between border-b px-6">
                    <span className="text-sm font-semibold tracking-tight">{appName}</span>
                    <nav className="flex items-center gap-4 text-sm">
                        {auth.user ? (
                            <Link
                                href="/dashboard"
                                className="rounded-md bg-primary px-3 py-2 font-medium text-primary-foreground"
                            >
                                Dashboard
                            </Link>
                        ) : (
                            <Link href="/login" className="text-muted-foreground hover:text-foreground">
                                Masuk
                            </Link>
                        )}
                    </nav>
                </header>
                <main className="mx-auto flex w-full max-w-4xl flex-1 flex-col justify-center px-6 py-16">
                    <p className="text-sm font-medium text-muted-foreground">{appName}</p>
                    <h1 className="mt-3 text-4xl font-semibold tracking-tight sm:text-5xl">
                        Situs rapi dan mudah dikembangkan.
                    </h1>
                    <p className="mt-4 max-w-2xl text-base text-muted-foreground">
                        Fondasi proyek siap: Inertia, React, TypeScript, dan Tailwind CSS.
                    </p>
                    <div className="mt-8">
                        <Link
                            href={auth.user ? '/dashboard' : '/login'}
                            className="inline-flex items-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                        >
                            {auth.user ? 'Buka dashboard' : 'Masuk ke admin'}
                        </Link>
                    </div>
                </main>
            </div>
        </>
    );
}

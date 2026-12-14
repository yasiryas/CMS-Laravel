import { Head, Link, router, usePage } from '@inertiajs/react';
import { Menu, X } from 'lucide-react';
import { useEffect, useRef, useState, type PropsWithChildren } from 'react';
import type { PageProps } from '@/types';
import SidebarNavigation from '@/components/admin/sidebar-navigation';

type AppLayoutProps = PropsWithChildren<{
    title?: string;
}>;

export default function AppLayout({ children, title }: AppLayoutProps) {
    const { appName, auth, flash } = usePage<PageProps>().props;
    const [mobileOpen, setMobileOpen] = useState(false);
    const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
    const toggleRef = useRef<HTMLButtonElement>(null);

    useEffect(() => {
        setSidebarCollapsed(window.localStorage.getItem('admin-sidebar-collapsed') === 'true');
    }, []);

    const toggleSidebar = () => {
        setSidebarCollapsed((collapsed) => {
            const nextCollapsed = !collapsed;
            window.localStorage.setItem('admin-sidebar-collapsed', String(nextCollapsed));
            return nextCollapsed;
        });
    };

    useEffect(() => {
        if (!mobileOpen) {
            return;
        }

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setMobileOpen(false);
                toggleRef.current?.focus();
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [mobileOpen]);

    const closeMobile = () => {
        setMobileOpen(false);
        window.requestAnimationFrame(() => toggleRef.current?.focus());
    };

    return (
        <div className="min-h-screen bg-muted/40">
            <div className="flex min-h-screen">
                <aside id="desktop-admin-sidebar" className={`hidden shrink-0 flex-col border-r bg-background transition-[width] duration-200 md:flex ${sidebarCollapsed ? 'w-[5.5rem]' : 'w-64'}`}>
                    <div className={`flex h-14 items-center border-b ${sidebarCollapsed ? 'justify-center px-2' : 'px-6'}`}>
                        <Link href="/dashboard" title={sidebarCollapsed ? appName : undefined} className="truncate text-sm font-semibold tracking-tight">
                            {sidebarCollapsed ? appName.slice(0, 1).toUpperCase() : appName}
                        </Link>
                    </div>
                    <SidebarNavigation collapsed={sidebarCollapsed} />
                </aside>

                {mobileOpen ? (
                    <div className="fixed inset-0 z-50 md:hidden">
                        <button
                            type="button"
                            aria-label="Tutup navigasi"
                            onClick={closeMobile}
                            className="absolute inset-0 bg-black/30"
                        />
                        <aside
                            id="mobile-admin-navigation"
                            className="absolute inset-y-0 left-0 w-72 max-w-[85vw] border-r bg-background shadow-lg"
                        >
                            <div className="flex h-14 items-center justify-between border-b px-4">
                                <Link href="/dashboard" className="text-sm font-semibold tracking-tight" onClick={closeMobile}>
                                    {appName}
                                </Link>
                                <button
                                    type="button"
                                    onClick={closeMobile}
                                    className="inline-flex size-9 items-center justify-center rounded-md border hover:bg-muted"
                                >
                                    <X className="size-4" aria-hidden="true" />
                                    <span className="sr-only">Tutup navigasi</span>
                                </button>
                            </div>
                            <SidebarNavigation onNavigate={closeMobile} />
                        </aside>
                    </div>
                ) : null}

                <div className="flex min-w-0 flex-1 flex-col">
                    <header className="flex h-14 items-center justify-between border-b bg-background px-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            <button
                                type="button"
                                onClick={toggleSidebar}
                                aria-label={sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'}
                                aria-controls="desktop-admin-sidebar"
                                aria-expanded={!sidebarCollapsed}
                                className="hidden size-9 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 md:inline-flex"
                            >
                                <Menu className="size-4" aria-hidden="true" />
                            </button>
                            <button
                                ref={toggleRef}
                                type="button"
                                aria-expanded={mobileOpen}
                                aria-controls="mobile-admin-navigation"
                                aria-label={mobileOpen ? 'Tutup navigasi' : 'Buka navigasi'}
                                onClick={() => setMobileOpen((open) => !open)}
                                className="inline-flex size-9 items-center justify-center rounded-md border bg-background hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 md:hidden"
                            >
                                {mobileOpen ? (
                                    <X className="size-4" aria-hidden="true" />
                                ) : (
                                    <Menu className="size-4" aria-hidden="true" />
                                )}
                            </button>
                            <span className="text-sm font-medium text-muted-foreground">{appName}</span>
                            {title ? <h1 className="text-sm font-semibold">{title}</h1> : null}
                        </div>
                        <div className="flex items-center gap-3 text-sm">
                            <span className="text-muted-foreground">{auth.user?.name ?? 'Tamu'}</span>
                            {auth.user ? (
                                <button type="button" onClick={() => router.post('/logout')} className="rounded-md border px-3 py-1.5 text-sm font-medium hover:bg-muted">Keluar</button>
                            ) : null}
                        </div>
                    </header>
                    <main className="flex-1 p-4 sm:p-6">
                        {flash?.success ? <div className="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{flash.success}</div> : null}
                        {flash?.error ? <div className="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{flash.error}</div> : null}
                        {children}
                    </main>
                </div>
            </div>
        </div>
    );
}




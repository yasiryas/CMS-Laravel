import { Link, usePage } from '@inertiajs/react';
import {
    Activity,
    FileText,
    Images,
    LayoutDashboard,
    Menu,
    Settings,
    ShieldCheck,
    Tags,
    Users,
} from 'lucide-react';
import type { ComponentType } from 'react';
import type { PageProps } from '@/types';

type SidebarNavigationProps = {
    onNavigate?: () => void;
    collapsed?: boolean;
};

type NavigationItem = {
    label: string;
    href: string;
    permission?: string;
    icon: ComponentType<{ className?: string; 'aria-hidden'?: 'true' }>;
};

export default function SidebarNavigation({ onNavigate, collapsed = false }: SidebarNavigationProps) {
    const page = usePage<PageProps>();
    const { auth } = page.props;
    const url = page.url ?? '';
    const permissions = auth.user?.permissions ?? [];
    const can = (permission: string) => permissions.includes(permission);
    const [pathname, search = ''] = (url ?? '').split('?');
    const type = new URLSearchParams(search).get('type');

    const isActive = (href: string, exact = false) => {
        if (href === '/dashboard') {
            return pathname === '/dashboard';
        }

        if (href.startsWith('/admin/entries')) {
            const hrefType = new URL(href, 'https://cms.local').searchParams.get('type');
            return pathname === '/admin/entries' && type === hrefType;
        }

        return exact ? pathname === href : pathname.startsWith(href);
    };

    const groups: Array<{ label: string; items: NavigationItem[] }> = [
        {
            label: 'Dashboard',
            items: [
                {
                    label: 'Ringkasan',
                    href: '/dashboard',
                    icon: LayoutDashboard,
                },
            ],
        },
        {
            label: 'Konten',
            items: [
                { label: 'Post', href: '/admin/entries?type=post', permission: 'entries.view', icon: FileText },
                { label: 'Page', href: '/admin/entries?type=page', permission: 'entries.view', icon: FileText },
                { label: 'Kategori & Tag', href: '/admin/taxonomies', permission: 'entries.view', icon: Tags },
                { label: 'Media', href: '/admin/media', permission: 'media.view', icon: Images },
            ],
        },
        {
            label: 'Situs',
            items: [
                { label: 'Menu', href: '/admin/menus', permission: 'settings.manage', icon: Menu },
                { label: 'Redirect', href: '/admin/redirects', permission: 'settings.manage', icon: Activity },
                { label: 'Pengaturan', href: '/admin/settings', permission: 'settings.manage', icon: Settings },
            ],
        },
        {
            label: 'Administrasi',
            items: [
                { label: 'Pengguna', href: '/admin/users', permission: 'users.view', icon: Users },
                { label: 'Peran', href: '/admin/roles', permission: 'roles.view', icon: ShieldCheck },
                { label: 'Activity Log', href: '/admin/activity-logs', permission: 'settings.manage', icon: Activity },
            ],
        },
    ];

    return (
        <nav className={`flex-1 overflow-y-auto ${collapsed ? 'space-y-4 p-2' : 'space-y-5 p-3'}`} aria-label="Navigasi administrasi">
            {groups.map((group) => {
                const items = group.items.filter((item) => !item.permission || can(item.permission));

                if (items.length === 0) {
                    return null;
                }

                return (
                    <div key={group.label} className={`space-y-1 ${collapsed ? 'border-b pb-3 last:border-0' : ''}`}>
                        {!collapsed ? <p className="px-3 pb-1 text-xs font-semibold text-muted-foreground">{group.label}</p> : null}
                        {items.map((item) => {
                            const Icon = item.icon;
                            const active = isActive(item.href);

                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    onClick={onNavigate}
                                    aria-current={active ? 'page' : undefined}
                                    title={collapsed ? item.label : undefined}
                                    className={`flex rounded-md text-sm font-medium transition-colors ${collapsed
                                        ? 'min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 text-center text-[10px] leading-tight'
                                        : 'items-center gap-3 px-3 py-2'
                                    } ${
                                        active
                                            ? 'bg-primary/10 text-primary'
                                            : 'text-foreground hover:bg-muted'
                                    }`}
                                >
                                    <Icon className={`shrink-0 ${collapsed ? 'size-5' : 'size-4'}`} aria-hidden="true" />
                                    <span className={collapsed ? 'line-clamp-2' : ''}>{item.label}</span>
                                </Link>
                            );
                        })}
                    </div>
                );
            })}
        </nav>
    );
}

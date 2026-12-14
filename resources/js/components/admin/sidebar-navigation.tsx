import { Link, usePage } from '@inertiajs/react';
import {
    Activity,
    BarChart3,
    Briefcase,
    ChevronDown,
    FileText,
    Handshake,
    Images,
    LayoutDashboard,
    Link2,
    Menu,
    MessageSquareQuote,
    Settings,
    ShieldCheck,
    Stethoscope,
    Tags,
    UserRound,
    Users,
} from 'lucide-react';
import { useEffect, useState, type ComponentType } from 'react';
import type { ContentTypeNavItem, PageProps } from '@/types';

type SidebarNavigationProps = {
    onNavigate?: () => void;
    collapsed?: boolean;
};

type NavigationItem = {
    label: string;
    href?: string;
    permission?: string;
    icon: ComponentType<{ className?: string; 'aria-hidden'?: 'true' }>;
    children?: NavigationItem[];
};

export default function SidebarNavigation({ onNavigate, collapsed = false }: SidebarNavigationProps) {
    const page = usePage<PageProps>();
    const { auth, contentTypes } = page.props;
    const url = page.url ?? '';
    const permissions = auth.user?.permissions ?? [];
    const can = (permission: string) => permissions.includes(permission);
    const [pathname, search = ''] = (url ?? '').split('?');
    const type = new URLSearchParams(search).get('type');
    const [openGroups, setOpenGroups] = useState<Record<string, boolean>>({});

    const contentTypeIcon = (handle: string): ComponentType<{ className?: string; 'aria-hidden'?: 'true' }> => {
        switch (handle) {
            case 'service':
                return Stethoscope;
            case 'doctor':
                return UserRound;
            case 'job':
                return Briefcase;
            case 'partner':
                return Handshake;
            case 'testimonial':
                return MessageSquareQuote;
            case 'post':
            case 'page':
            default:
                return FileText;
        }
    };

    const contentItems = (contentTypes ?? []).map((contentType: ContentTypeNavItem) => ({
        label: contentType.name,
        href: `/admin/entries?type=${contentType.handle}`,
        permission: 'entries.view' as const,
        icon: contentTypeIcon(contentType.handle),
    }));

    const isActive = (href?: string, exact = false) => {
        if (!href) {
            return false;
        }

        if (href === '/dashboard') {
            return pathname === '/dashboard';
        }

        if (href.startsWith('/admin/entries')) {
            const hrefType = new URL(href, 'https://cms.local').searchParams.get('type');
            return pathname === '/admin/entries' && type === hrefType;
        }

        return exact ? pathname === href : pathname.startsWith(href);
    };

    const visible = (item: NavigationItem): boolean => {
        if (item.permission && !can(item.permission)) {
            return false;
        }

        if (item.children) {
            return item.children.some((child) => visible(child));
        }

        return true;
    };

    const groups: Array<{ label: string; items: NavigationItem[] }> = [
        {
            label: 'Utama',
            items: [
                {
                    label: 'Dashboard',
                    href: '/dashboard',
                    icon: LayoutDashboard,
                },
            ],
        },
        {
            label: 'Manajemen',
            items: [
                {
                    label: 'Konten',
                    icon: FileText,
                    children: [
                        ...contentItems,
                        { label: 'Kategori & Tag', href: '/admin/taxonomies', permission: 'entries.view', icon: Tags },
                    ],
                },
                { label: 'Media', href: '/admin/media', permission: 'media.view', icon: Images },
                {
                    label: 'Tampilan',
                    icon: Menu,
                    children: [
                        { label: 'Menu Navigasi', href: '/admin/menus', permission: 'settings.manage', icon: Menu },
                        { label: 'Redirect', href: '/admin/redirects', permission: 'settings.manage', icon: Activity },
                    ],
                },
                {
                    label: 'Sistem',
                    icon: Settings,
                    children: [
                        { label: 'Pengaturan', href: '/admin/settings', permission: 'settings.manage', icon: Settings },
                        { label: 'Site Kit', href: '/admin/site-kit', permission: 'settings.manage', icon: BarChart3 },
                        { label: 'Shortlink', href: '/admin/short-links', permission: 'settings.manage', icon: Link2 },
                        { label: 'Pengguna', href: '/admin/users', permission: 'users.view', icon: Users },
                        { label: 'Peran', href: '/admin/roles', permission: 'roles.view', icon: ShieldCheck },
                        { label: 'Log Aktivitas', href: '/admin/activity-logs', permission: 'settings.manage', icon: Activity },
                    ],
                },
            ],
        },
    ];

    useEffect(() => {
        const nextOpen: Record<string, boolean> = {};

        groups.forEach((group) => {
            group.items.forEach((item) => {
                if (item.children?.some((child) => isActive(child.href))) {
                    nextOpen[item.label] = true;
                }
            });
        });

        setOpenGroups((current) => ({ ...nextOpen, ...current }));
    }, [pathname, search]);

    const renderChild = (item: NavigationItem) => {
        const Icon = item.icon;
        const active = isActive(item.href);

        return (
            <Link
                key={item.href ?? item.label}
                href={item.href ?? '#'}
                onClick={onNavigate}
                aria-current={active ? 'page' : undefined}
                className={`flex items-center gap-3 rounded-md py-2 pr-3 pl-10 text-sm transition-colors ${
                    active ? 'bg-primary/10 font-medium text-primary' : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                }`}
            >
                <Icon className="size-4 shrink-0" aria-hidden="true" />
                <span className="truncate">{item.label}</span>
            </Link>
        );
    };

    const renderItem = (item: NavigationItem) => {
        const Icon = item.icon;
        const children = item.children?.filter((child) => visible(child)) ?? [];
        const active = isActive(item.href) || children.some((child) => isActive(child.href));

        if (children.length > 0 && !collapsed) {
            const open = openGroups[item.label] ?? active;

            return (
                <div key={item.label} className="space-y-1">
                    <button
                        type="button"
                        onClick={() => setOpenGroups((current) => ({ ...current, [item.label]: !open }))}
                        aria-expanded={open}
                        className={`flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors ${
                            active ? 'bg-primary/10 text-primary' : 'text-foreground hover:bg-muted'
                        }`}
                    >
                        <Icon className="size-4 shrink-0" aria-hidden="true" />
                        <span className="flex-1 truncate text-left">{item.label}</span>
                        <ChevronDown className={`size-4 shrink-0 text-muted-foreground transition-transform ${open ? 'rotate-180' : ''}`} aria-hidden="true" />
                    </button>
                    {open ? <div className="space-y-1">{children.map(renderChild)}</div> : null}
                </div>
            );
        }

        const href = item.href ?? children[0]?.href ?? '#';

        return (
            <Link
                key={href + item.label}
                href={href}
                onClick={onNavigate}
                aria-current={isActive(item.href) ? 'page' : undefined}
                title={collapsed ? item.label : undefined}
                className={`flex rounded-md text-sm font-medium transition-colors ${
                    collapsed
                        ? 'min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 text-center text-[10px] leading-tight'
                        : 'items-center gap-3 px-3 py-2'
                } ${active ? 'bg-primary/10 text-primary' : 'text-foreground hover:bg-muted'}`}
            >
                <Icon className={`shrink-0 ${collapsed ? 'size-5' : 'size-4'}`} aria-hidden="true" />
                <span className={collapsed ? 'line-clamp-2' : ''}>{item.label}</span>
            </Link>
        );
    };

    return (
        <nav className={`flex-1 overflow-y-auto ${collapsed ? 'space-y-4 p-2' : 'space-y-5 p-3'}`} aria-label="Navigasi administrasi">
            {groups.map((group) => {
                const items = group.items.filter((item) => visible(item));

                if (items.length === 0) {
                    return null;
                }

                return (
                    <div key={group.label} className={`space-y-1 ${collapsed ? 'border-b pb-3 last:border-0' : ''}`}>
                        {!collapsed ? <p className="px-3 pb-1 text-xs font-semibold text-muted-foreground">{group.label}</p> : null}
                        {items.map(renderItem)}
                    </div>
                );
            })}
        </nav>
    );
}

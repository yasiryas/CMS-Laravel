import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowRight,
    ArrowUp,
    Check,
    ClipboardCheck,
    FileText,
    Images,
    Plus,
    Settings,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type DashboardProps = PageProps<{
    metrics: {
        entriesTotal: number | null;
        published: number | null;
        needsAttention: number | null;
        media: number | null;
    };
    recentEntries: Array<{
        id: number;
        title: string;
        type: string | null;
        status: string;
        updatedAt: string | null;
    }>;
    widgetOrder: string[];
    visibleWidgets: string[];
    availableWidgets: string[];
    permissions: {
        entriesCreate: boolean;
        entriesUpdate: boolean;
        mediaCreate: boolean;
        settingsManage: boolean;
    };
}>;

const widgetLabels: Record<string, string> = {
    entries_total: 'Semua konten',
    entries_published: 'Sudah terbit',
    entries_attention: 'Perlu perhatian',
    media_total: 'Media',
    recent_entries: 'Konten terbaru',
    quick_actions: 'Tindakan cepat',
};

const statusLabels: Record<string, string> = {
    draft: 'Draft',
    pending: 'Menunggu review',
    scheduled: 'Terjadwal',
    published: 'Terbit',
    archived: 'Arsip',
};

export default function Dashboard() {
    const {
        auth,
        metrics,
        recentEntries,
        widgetOrder,
        visibleWidgets,
        availableWidgets,
        permissions,
    } = usePage<DashboardProps>().props;
    const [isConfiguring, setIsConfiguring] = useState(false);
    const form = useForm({
        widget_order: widgetOrder,
        visible_widgets: visibleWidgets,
    });

    useEffect(() => {
        form.setData({
            widget_order: widgetOrder,
            visible_widgets: visibleWidgets,
        });
    }, [widgetOrder, visibleWidgets]);

    function moveWidget(index: number, direction: -1 | 1) {
        const targetIndex = index + direction;

        if (targetIndex < 0 || targetIndex >= form.data.widget_order.length) {
            return;
        }

        const nextOrder = [...form.data.widget_order];
        [nextOrder[index], nextOrder[targetIndex]] = [nextOrder[targetIndex], nextOrder[index]];
        form.setData('widget_order', nextOrder);
    }

    function toggleWidget(widget: string) {
        const nextVisible = form.data.visible_widgets.includes(widget)
            ? form.data.visible_widgets.filter((visibleWidget) => visibleWidget !== widget)
            : [...form.data.visible_widgets, widget];

        form.setData('visible_widgets', nextVisible);
    }

    function restoreWidgets() {
        form.setData({
            widget_order: availableWidgets,
            visible_widgets: availableWidgets,
        });
    }

    function savePreferences() {
        form.put('/dashboard/preferences', {
            preserveScroll: true,
            onSuccess: () => setIsConfiguring(false),
        });
    }

    const visibleOrder = form.data.widget_order.filter((widget) =>
        form.data.visible_widgets.includes(widget),
    );

    function renderWidget(widget: string) {
        if (widget === 'entries_total') {
            return <MetricWidget key={widget} label={widgetLabels[widget]} value={metrics.entriesTotal} icon={FileText} />;
        }

        if (widget === 'entries_published') {
            return <MetricWidget key={widget} label={widgetLabels[widget]} value={metrics.published} icon={ClipboardCheck} />;
        }

        if (widget === 'entries_attention') {
            return <MetricWidget key={widget} label={widgetLabels[widget]} value={metrics.needsAttention} icon={ArrowRight} />;
        }

        if (widget === 'media_total') {
            return <MetricWidget key={widget} label={widgetLabels[widget]} value={metrics.media} icon={Images} />;
        }

        if (widget === 'quick_actions') {
            return (
                <section key={widget} className="rounded-lg border bg-background p-5 sm:col-span-2 xl:col-span-4">
                    <h2 className="text-sm font-semibold">Tindakan cepat</h2>
                    <div className="mt-4 flex flex-wrap gap-2">
                        {permissions.entriesCreate ? (
                            <Link href="/admin/entries/create?type=post" className="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground">
                                <Plus className="size-4" aria-hidden="true" />
                                Tambah post
                            </Link>
                        ) : null}
                        {permissions.mediaCreate ? (
                            <Link href="/admin/media" className="inline-flex h-9 items-center gap-2 rounded-md border bg-background px-3 text-sm font-medium hover:bg-muted">
                                <Images className="size-4" aria-hidden="true" />
                                Kelola media
                            </Link>
                        ) : null}
                        {permissions.settingsManage ? (
                            <Link href="/admin/settings" className="inline-flex h-9 items-center gap-2 rounded-md border bg-background px-3 text-sm font-medium hover:bg-muted">
                                <Settings className="size-4" aria-hidden="true" />
                                Pengaturan
                            </Link>
                        ) : null}
                    </div>
                </section>
            );
        }

        if (widget === 'recent_entries') {
            return (
                <section key={widget} className="overflow-hidden rounded-lg border bg-background sm:col-span-2 xl:col-span-4">
                    <div className="flex items-center justify-between border-b px-5 py-4">
                        <h2 className="text-sm font-semibold">Konten terbaru</h2>
                        <Link href="/admin/entries" className="text-sm font-medium text-primary underline underline-offset-4">
                            Lihat semua
                        </Link>
                    </div>
                    {recentEntries.length > 0 ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b bg-muted/30 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-5 py-3 font-medium">Judul</th>
                                        <th className="px-5 py-3 font-medium">Jenis</th>
                                        <th className="px-5 py-3 font-medium">Status</th>
                                        <th className="px-5 py-3 font-medium">Diperbarui</th>
                                        {permissions.entriesUpdate ? <th className="px-5 py-3 font-medium">Aksi</th> : null}
                                    </tr>
                                </thead>
                                <tbody>
                                    {recentEntries.map((entry) => (
                                        <tr key={entry.id} className="border-b last:border-b-0">
                                            <td className="max-w-64 px-5 py-3 font-medium">{entry.title}</td>
                                            <td className="px-5 py-3 text-muted-foreground">{entry.type ?? '—'}</td>
                                            <td className="px-5 py-3 text-muted-foreground">{statusLabels[entry.status] ?? entry.status}</td>
                                            <td className="whitespace-nowrap px-5 py-3 text-muted-foreground">
                                                {entry.updatedAt ? new Date(entry.updatedAt).toLocaleDateString('id-ID') : '—'}
                                            </td>
                                            {permissions.entriesUpdate ? (
                                                <td className="px-5 py-3">
                                                    <Link href={`/admin/entries/${entry.id}/edit`} className="text-sm font-medium underline underline-offset-4">
                                                        Edit
                                                    </Link>
                                                </td>
                                            ) : null}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="px-5 py-8 text-sm text-muted-foreground">Belum ada konten.</div>
                    )}
                </section>
            );
        }

        return null;
    }

    return (
        <AppLayout title="Dashboard">
            <Head title="Dashboard" />
            <div className="flex flex-wrap items-start justify-between gap-4">
                <PageHeader
                    title="Dashboard"
                    description={`Selamat datang, ${auth.user?.name ?? 'Admin'}.`}
                />
                {availableWidgets.length > 0 ? (
                    <button
                        type="button"
                        aria-expanded={isConfiguring}
                        aria-controls="dashboard-widget-settings"
                        onClick={() => setIsConfiguring((open) => !open)}
                        className="inline-flex h-9 items-center gap-2 rounded-md border bg-background px-3 text-sm font-medium hover:bg-muted"
                    >
                        <Settings className="size-4" aria-hidden="true" />
                        Atur widget
                    </button>
                ) : null}
            </div>

            {isConfiguring ? (
                <section id="dashboard-widget-settings" className="mb-6 rounded-lg border bg-background p-5" aria-labelledby="dashboard-widget-settings-title">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 id="dashboard-widget-settings-title" className="text-sm font-semibold">Atur dashboard</h2>
                            <p className="mt-1 text-sm text-muted-foreground">Pilih widget yang tampil dan atur urutannya.</p>
                        </div>
                        <button type="button" onClick={restoreWidgets} className="text-sm font-medium text-primary underline underline-offset-4">
                            Tampilkan semua
                        </button>
                    </div>

                    <ul className="mt-4 divide-y rounded-md border">
                        {form.data.widget_order.map((widget, index) => (
                            <li key={widget} className="flex items-center gap-3 px-3 py-2.5">
                                <input
                                    id={`dashboard-widget-${widget}`}
                                    type="checkbox"
                                    checked={form.data.visible_widgets.includes(widget)}
                                    onChange={() => toggleWidget(widget)}
                                    className="size-4 rounded border-input accent-primary focus-visible:ring-2 focus-visible:ring-ring"
                                />
                                <label htmlFor={`dashboard-widget-${widget}`} className="min-w-0 flex-1 text-sm font-medium">
                                    {widgetLabels[widget] ?? widget}
                                </label>
                                <button
                                    type="button"
                                    aria-label={`Pindahkan ${widgetLabels[widget] ?? widget} ke atas`}
                                    disabled={index === 0}
                                    onClick={() => moveWidget(index, -1)}
                                    className="inline-flex size-8 items-center justify-center rounded-md border hover:bg-muted disabled:opacity-40"
                                >
                                    <ArrowUp className="size-4" aria-hidden="true" />
                                </button>
                                <button
                                    type="button"
                                    aria-label={`Pindahkan ${widgetLabels[widget] ?? widget} ke bawah`}
                                    disabled={index === form.data.widget_order.length - 1}
                                    onClick={() => moveWidget(index, 1)}
                                    className="inline-flex size-8 items-center justify-center rounded-md border hover:bg-muted disabled:opacity-40"
                                >
                                    <ArrowDown className="size-4" aria-hidden="true" />
                                </button>
                            </li>
                        ))}
                    </ul>

                    <div className="mt-4 flex justify-end">
                        <button
                            type="button"
                            onClick={savePreferences}
                            disabled={form.processing}
                            className="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground disabled:opacity-60"
                        >
                            <Check className="size-4" aria-hidden="true" />
                            {form.processing ? 'Menyimpan…' : 'Simpan pengaturan'}
                        </button>
                    </div>
                </section>
            ) : null}

            {visibleOrder.length > 0 ? (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {visibleOrder.map((widget) => renderWidget(widget))}
                </div>
            ) : (
                <section className="rounded-lg border border-dashed bg-background px-6 py-10 text-center">
                    <h2 className="text-base font-semibold">Dashboard kosong</h2>
                    <p className="mt-2 text-sm text-muted-foreground">Tampilkan widget untuk melihat ringkasan CMS.</p>
                    {availableWidgets.length > 0 ? (
                        <button
                            type="button"
                            onClick={() => {
                                restoreWidgets();
                                setIsConfiguring(true);
                            }}
                            className="mt-4 inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground"
                        >
                            <Plus className="size-4" aria-hidden="true" />
                            Tampilkan widget bawaan
                        </button>
                    ) : null}
                </section>
            )}
        </AppLayout>
    );
}

function MetricWidget({
    label,
    value,
    icon: Icon,
}: {
    label: string;
    value: number | null;
    icon: typeof FileText;
}) {
    return (
        <section className="rounded-lg border bg-background p-5">
            <div className="flex items-center justify-between">
                <p className="text-sm font-medium text-muted-foreground">{label}</p>
                <Icon className="size-4 text-muted-foreground" aria-hidden="true" />
            </div>
            <p className="mt-3 text-3xl font-semibold tracking-tight">{value ?? '—'}</p>
        </section>
    );
}

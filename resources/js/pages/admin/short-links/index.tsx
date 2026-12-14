import { Head, Link, router, useForm } from '@inertiajs/react';
import { Copy, ExternalLink, Pencil, QrCode, Trash2, X } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import QRCode from 'react-qr-code';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type ShortLink = {
    id: number;
    title: string | null;
    code: string;
    destination_url: string;
    short_url: string;
    clicks: number;
    is_active: boolean;
    last_clicked_at: string | null;
    created_at: string | null;
};

type Props = PageProps<{ shortLinks: { data: ShortLink[]; links: { url: string | null; label: string; active: boolean }[] } }>;

const emptyForm = { title: '', code: '', destination_url: '', is_active: true };

export default function ShortLinksIndex({ shortLinks }: Props) {
    const form = useForm(emptyForm);
    const [editing, setEditing] = useState<ShortLink | null>(null);
    const [qrFor, setQrFor] = useState<ShortLink | null>(null);
    const [copiedId, setCopiedId] = useState<number | null>(null);

    function submit(e: FormEvent) {
        e.preventDefault();
        if (editing) {
            form.put(`/admin/short-links/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    setEditing(null);
                    form.reset();
                },
            });
            return;
        }

        form.post('/admin/short-links', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    function startEdit(item: ShortLink) {
        setEditing(item);
        form.setData({
            title: item.title ?? '',
            code: item.code,
            destination_url: item.destination_url,
            is_active: item.is_active,
        });
    }

    function cancelEdit() {
        setEditing(null);
        form.reset();
    }

    async function copy(text: string, id: number) {
        try {
            await navigator.clipboard.writeText(text);
            setCopiedId(id);
            window.setTimeout(() => setCopiedId(null), 1500);
        } catch {
            window.prompt('Salin URL:', text);
        }
    }

    function downloadQr() {
        const svg = document.getElementById('shortlink-qr-svg');
        if (!svg || !qrFor) return;
        const serializer = new XMLSerializer();
        const source = serializer.serializeToString(svg);
        const blob = new Blob([source], { type: 'image/svg+xml;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `qr-${qrFor.code}.svg`;
        a.click();
        URL.revokeObjectURL(url);
    }

    return (
        <AppLayout title="Shortlink">
            <Head title="Shortlink" />
            <PageHeader title="Shortlink (Yasyes Shortcut)" description="Perpendek URL, bagikan kode singkat, dan buat QR." />

            <div className="grid gap-6 xl:grid-cols-[380px_minmax(0,1fr)]">
                <form onSubmit={submit} className="space-y-4 rounded-lg border bg-background p-5">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-sm font-semibold text-foreground">{editing ? 'Edit shortlink' : 'Buat shortlink'}</h2>
                        {editing && (
                            <button type="button" onClick={cancelEdit} className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground">
                                <X className="size-3.5" /> Batal
                            </button>
                        )}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="title">Judul (opsional)</label>
                        <input id="title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="Contoh: Promo IG" />
                        {form.errors.title && <p className="mt-1 text-xs text-red-600">{form.errors.title}</p>}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="destination_url">URL tujuan</label>
                        <input id="destination_url" value={form.data.destination_url} onChange={(e) => form.setData('destination_url', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="https://..." required />
                        {form.errors.destination_url && <p className="mt-1 text-xs text-red-600">{form.errors.destination_url}</p>}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="code">Kode singkat {editing ? '' : '(kosongkan = otomatis)'}</label>
                        <div className="flex items-center gap-2">
                            <span className="rounded-md border bg-muted px-2 py-2 text-xs text-muted-foreground">/s/</span>
                            <input id="code" value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="promo-ig" />
                        </div>
                        {form.errors.code && <p className="mt-1 text-xs text-red-600">{form.errors.code}</p>}
                    </div>
                    <label className="flex items-center gap-2 text-sm">
                        <input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} className="rounded border" />
                        Aktif
                    </label>
                    <button type="submit" disabled={form.processing} className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                        {editing ? 'Simpan perubahan' : 'Buat shortlink'}
                    </button>
                </form>

                <div className="space-y-4">
                    <div className="overflow-x-auto rounded-lg border bg-background">
                        <table className="min-w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">Shortlink</th>
                                    <th className="px-4 py-3 font-medium">Tujuan</th>
                                    <th className="px-4 py-3 font-medium">Klik</th>
                                    <th className="px-4 py-3 font-medium">Status</th>
                                    <th className="px-4 py-3 font-medium">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {shortLinks.data.length === 0 && (
                                    <tr><td colSpan={5} className="px-4 py-8 text-center text-muted-foreground">Belum ada shortlink.</td></tr>
                                )}
                                {shortLinks.data.map((item) => (
                                    <tr key={item.id} className="border-t align-top">
                                        <td className="px-4 py-3">
                                            <p className="font-medium text-foreground">{item.title || item.code}</p>
                                            <a href={item.short_url} target="_blank" rel="noreferrer" className="mt-0.5 inline-flex items-center gap-1 text-xs text-primary hover:underline">
                                                /s/{item.code} <ExternalLink className="size-3" />
                                            </a>
                                        </td>
                                        <td className="max-w-[280px] px-4 py-3">
                                            <p className="truncate text-xs text-muted-foreground" title={item.destination_url}>{item.destination_url}</p>
                                        </td>
                                        <td className="px-4 py-3 tabular-nums text-muted-foreground">{item.clicks}</td>
                                        <td className="px-4 py-3">
                                            <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${item.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>
                                                {item.is_active ? 'Aktif' : 'Nonaktif'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <button type="button" onClick={() => copy(item.short_url, item.id)} className="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-xs hover:bg-muted" title="Salin">
                                                    <Copy className="size-3.5" /> {copiedId === item.id ? 'Disalin' : 'Salin'}
                                                </button>
                                                <button type="button" onClick={() => setQrFor(item)} className="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-xs hover:bg-muted" title="QR">
                                                    <QrCode className="size-3.5" /> QR
                                                </button>
                                                <button type="button" onClick={() => startEdit(item)} className="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-xs hover:bg-muted">
                                                    <Pencil className="size-3.5" /> Edit
                                                </button>
                                                <button type="button" onClick={() => { if (confirm('Hapus shortlink ini?')) router.delete(`/admin/short-links/${item.id}`, { preserveScroll: true }); }} className="inline-flex items-center gap-1 rounded-md border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-50">
                                                    <Trash2 className="size-3.5" /> Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {shortLinks.links.map((link, i) =>
                            link.url ? (
                                <Link key={i} href={link.url} preserveScroll className={`rounded-md border px-3 py-1.5 text-xs ${link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'}`} dangerouslySetInnerHTML={{ __html: link.label }} />
                            ) : (
                                <span key={i} className="px-2 py-1.5 text-xs text-muted-foreground" dangerouslySetInnerHTML={{ __html: link.label }} />
                            ),
                        )}
                    </div>
                </div>
            </div>

            {qrFor && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true" aria-label="QR shortlink">
                    <div className="w-full max-w-sm rounded-lg bg-background p-5 shadow-lg">
                        <div className="mb-4 flex items-start justify-between gap-3">
                            <div>
                                <h3 className="text-sm font-semibold text-foreground">QR Shortlink</h3>
                                <p className="mt-1 break-all text-xs text-muted-foreground">{qrFor.short_url}</p>
                            </div>
                            <button type="button" onClick={() => setQrFor(null)} className="rounded-md p-1 text-muted-foreground hover:bg-muted hover:text-foreground" aria-label="Tutup">
                                <X className="size-4" />
                            </button>
                        </div>
                        <div className="flex justify-center rounded-md border bg-white p-4">
                            <QRCode id="shortlink-qr-svg" value={qrFor.short_url} size={220} />
                        </div>
                        <div className="mt-4 flex gap-2">
                            <button type="button" onClick={downloadQr} className="flex-1 rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground">Download QR (SVG)</button>
                            <button type="button" onClick={() => copy(qrFor.short_url, qrFor.id)} className="rounded-md border px-3 py-2 text-sm hover:bg-muted">Salin URL</button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}

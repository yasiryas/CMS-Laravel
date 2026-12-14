import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import SelectField from '@/components/admin/select-field';
import type { PageProps } from '@/types';

type Menu = { id: number; name: string; handle: string; location?: string | null };
type Item = { id: number; label: string; type: string; url?: string | null; entry_id?: number | null; entry_title?: string | null; target: string; sort_order: number; is_active: boolean; children: Item[] };
type EntryOption = { id: number; title: string; slug: string; type?: string; handle?: string };
type FlatItem = { id: number; label: string; parent_id?: number | null };
type Props = PageProps<{ menu: Menu; items: Item[]; entries: EntryOption[]; allItems: FlatItem[] }>;

const emptyItem = { label: '', type: 'url', url: '', entry_id: '', parent_id: '', target: '_self', sort_order: 0, is_active: true as boolean };

export default function MenuEdit({ menu, items, entries, allItems }: Props) {
    const menuForm = useForm({ name: menu.name, handle: menu.handle, location: menu.location ?? '' });
    const itemForm = useForm(emptyItem);
    const [orderedItems, setOrderedItems] = useState<Item[]>(items);
    const [dragId, setDragId] = useState<number | null>(null);
    const [editingItem, setEditingItem] = useState<Item | null>(null);

    useEffect(() => {
        setOrderedItems(items);
    }, [items]);

    function submitMenu(e: FormEvent) {
        e.preventDefault();
        menuForm.put(`/admin/menus/${menu.id}`);
    }

    function submitItem(e: FormEvent) {
        e.preventDefault();
        if (editingItem) {
            itemForm.put(`/admin/menus/${menu.id}/items/${editingItem.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    setEditingItem(null);
                    itemForm.reset();
                    itemForm.setData(emptyItem);
                },
            });
            return;
        }
        itemForm.post(`/admin/menus/${menu.id}/items`, {
            preserveScroll: true,
            onSuccess: () => {
                itemForm.reset();
                itemForm.setData(emptyItem);
            },
        });
    }

    function startEdit(item: Item, parentId: string | number = '') {
        setEditingItem(item);
        itemForm.setData({
            label: item.label,
            type: item.type,
            url: item.url ?? '',
            entry_id: item.entry_id ?? '',
            parent_id: parentId,
            target: item.target ?? '_self',
            sort_order: item.sort_order ?? 0,
            is_active: item.is_active,
        });
    }

    function cancelEdit() {
        setEditingItem(null);
        itemForm.reset();
        itemForm.setData(emptyItem);
    }

    function removeItem(id: number) {
        if (confirm('Hapus item ini?')) router.delete(`/admin/menus/${menu.id}/items/${id}`, { preserveScroll: true });
    }

    function moveItem(targetId: number) {
        if (dragId === null || dragId === targetId) return;
        const next = [...orderedItems];
        const from = next.findIndex((item) => item.id === dragId);
        const to = next.findIndex((item) => item.id === targetId);
        if (from === -1 || to === -1) return;
        const [moved] = next.splice(from, 1);
        next.splice(to, 0, moved);
        setOrderedItems(next);
    }

    function saveOrder() {
        router.put(`/admin/menus/${menu.id}/items/reorder`, { ids: orderedItems.map((item) => item.id) }, { preserveScroll: true });
    }

    const orderChanged = orderedItems.map((item) => item.id).join(',') !== items.map((item) => item.id).join(',');

    const entryOptions = entries
        .filter((entry) => {
            if (itemForm.data.type === 'page') return entry.handle === 'page';
            if (itemForm.data.type === 'post') return entry.handle === 'post';
            return true;
        })
        .map((entry) => ({ value: entry.id, label: `${entry.title}${entry.type ? ` (${entry.type})` : ''}` }));

    const parentOptions = [
        { value: '', label: '— Tanpa parent (level atas) —' },
        ...allItems
            .filter((item) => item.id !== editingItem?.id)
            .map((item) => ({ value: item.id, label: item.label })),
    ];

    function renderItem(item: Item, depth = 0, parentId: string | number = '') {
        return (
            <div key={item.id}>
                <div
                    draggable={depth === 0}
                    onDragStart={depth === 0 ? () => setDragId(item.id) : undefined}
                    onDragOver={depth === 0 ? (event) => event.preventDefault() : undefined}
                    onDrop={depth === 0 ? () => { moveItem(item.id); setDragId(null); } : undefined}
                    className={`flex items-center justify-between gap-4 border-b px-4 py-3 text-sm ${dragId === item.id ? 'bg-muted/60' : ''}`}
                    style={{ paddingLeft: `${16 + depth * 24}px` }}
                >
                    <div className="flex items-center gap-3">
                        {depth === 0 ? <span className="cursor-grab text-muted-foreground" aria-hidden="true">⠿</span> : <span className="h-px w-4 bg-border" aria-hidden="true" />}
                        <div>
                            <div className="font-medium">{item.label} {!item.is_active ? <span className="ml-2 text-xs text-muted-foreground">(nonaktif)</span> : null}</div>
                            <div className="text-xs text-muted-foreground">{item.type}{item.entry_title ? ` · ${item.entry_title}` : item.url ? ` · ${item.url}` : ''}</div>
                        </div>
                    </div>
                    <div className="flex items-center gap-3">
                        <button type="button" className="text-primary underline underline-offset-4" onClick={() => startEdit(item, parentId)}>Edit</button>
                        <button type="button" className="text-red-600 underline underline-offset-4" onClick={() => removeItem(item.id)}>Hapus</button>
                    </div>
                </div>
                {item.children.map((child) => renderItem(child, depth + 1, item.id))}
            </div>
        );
    }

    return (
        <AppLayout title={`Menu: ${menu.name}`}>
            <Head title={`Menu: ${menu.name}`} />
            <PageHeader title={`Menu: ${menu.name}`} description="Kelola menu fleksibel: tambah link/konten, atur parent (bertingkat), urutkan, edit/hapus." />

            <div className="grid gap-6 xl:grid-cols-[340px_minmax(0,1fr)]">
                <div className="space-y-4">
                    <form onSubmit={submitMenu} className="space-y-4 rounded-lg border bg-background p-5">
                        <p className="text-sm font-medium">Detail menu</p>
                        <div>
                            <label className="mb-1 block text-sm font-medium">Nama</label>
                            <input value={menuForm.data.name} onChange={(e) => menuForm.setData('name', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium">Handle / Lokasi</label>
                            <input value={menuForm.data.handle} onChange={(e) => menuForm.setData('handle', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" placeholder="header / footer" />
                            <p className="mt-1 text-xs text-muted-foreground">Handle <code>header</code> atau <code>footer</code> dipakai otomatis oleh tema.</p>
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium">Lokasi (opsional)</label>
                            <input value={menuForm.data.location} onChange={(e) => menuForm.setData('location', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                        </div>
                        <div className="flex gap-3">
                            <button type="submit" disabled={menuForm.processing} className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">Simpan</button>
                            <button type="button" className="rounded-md border px-4 py-2 text-sm font-medium text-red-600" onClick={() => { if (confirm('Hapus menu ini?')) router.delete(`/admin/menus/${menu.id}`); }}>Hapus menu</button>
                        </div>
                    </form>

                    <form onSubmit={submitItem} className="space-y-4 rounded-lg border bg-background p-5">
                        <div className="flex items-center justify-between gap-3">
                            <p className="text-sm font-medium">{editingItem ? `Edit item: ${editingItem.label}` : 'Tambah item'}</p>
                            {editingItem ? <button type="button" onClick={cancelEdit} className="text-xs text-muted-foreground underline">Batal</button> : null}
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium">Label</label>
                            <input value={itemForm.data.label} onChange={(e) => itemForm.setData('label', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" required />
                        </div>
                        <div>
                            <label id="menu-item-type-label" className="mb-1 block text-sm font-medium" htmlFor="menu-item-type">Tipe</label>
                            <SelectField
                                id="menu-item-type"
                                labelId="menu-item-type-label"
                                value={itemForm.data.type}
                                options={[
                                    { value: 'url', label: 'URL kustom' },
                                    { value: 'page', label: 'Page' },
                                    { value: 'post', label: 'Post' },
                                    { value: 'entry', label: 'Konten (semua tipe)' },
                                ]}
                                onChange={(value) => itemForm.setData('type', value)}
                            />
                        </div>
                        {itemForm.data.type === 'url' ? (
                            <div>
                                <label className="mb-1 block text-sm font-medium">URL</label>
                                <input value={itemForm.data.url} onChange={(e) => itemForm.setData('url', e.target.value)} placeholder="https://... atau /path" className="w-full rounded-md border px-3 py-2 text-sm" />
                            </div>
                        ) : (
                            <div>
                                <label id="menu-entry-label" className="mb-1 block text-sm font-medium" htmlFor="menu-entry">Konten</label>
                                <SelectField
                                    id="menu-entry"
                                    labelId="menu-entry-label"
                                    value={itemForm.data.entry_id}
                                    options={[{ value: '', label: 'Pilih konten...' }, ...entryOptions]}
                                    onChange={(value) => itemForm.setData('entry_id', value)}
                                />
                            </div>
                        )}
                        <div>
                            <label id="menu-parent-label" className="mb-1 block text-sm font-medium" htmlFor="menu-parent">Parent (submenu)</label>
                            <SelectField
                                id="menu-parent"
                                labelId="menu-parent-label"
                                value={itemForm.data.parent_id}
                                options={parentOptions}
                                onChange={(value) => itemForm.setData('parent_id', value)}
                            />
                        </div>
                        <div>
                            <label id="menu-target-label" className="mb-1 block text-sm font-medium" htmlFor="menu-target">Target</label>
                            <SelectField
                                id="menu-target"
                                labelId="menu-target-label"
                                value={itemForm.data.target}
                                options={[
                                    { value: '_self', label: 'Tab sama' },
                                    { value: '_blank', label: 'Tab baru' },
                                ]}
                                onChange={(value) => itemForm.setData('target', value)}
                            />
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={itemForm.data.is_active} onChange={(e) => itemForm.setData('is_active', e.target.checked)} />
                            Aktif
                        </label>
                        <button type="submit" disabled={itemForm.processing} className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">
                            {editingItem ? 'Simpan perubahan' : 'Tambah item'}
                        </button>
                    </form>
                </div>

                <div className="rounded-lg border bg-background">
                    <div className="flex items-center justify-between gap-3 border-b px-4 py-3">
                        <p className="text-sm font-medium">Struktur item</p>
                        <button type="button" onClick={saveOrder} disabled={!orderChanged} className="rounded-md border px-3 py-1.5 text-xs font-medium disabled:opacity-50">Simpan urutan</button>
                    </div>
                    <div className="divide-y">
                        {orderedItems.map((item) => renderItem(item))}
                        {orderedItems.length === 0 ? <div className="px-4 py-8 text-center text-sm text-muted-foreground">Belum ada item.</div> : null}
                    </div>
                    <div className="border-t px-4 py-3 text-xs text-muted-foreground">
                        <Link href="/admin/menus" className="underline underline-offset-4">Kembali ke daftar menu</Link>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

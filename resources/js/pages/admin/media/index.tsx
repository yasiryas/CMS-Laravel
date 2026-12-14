import { Head, Link, router, usePage } from '@inertiajs/react';
import type { ChangeEvent, FormEvent } from 'react';
import { useRef, useState } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import type { PageProps } from '@/types';

type MediaRow = { id: number; url: string; original_name: string; mime_type: string; folder: string; size: number; alt?: string | null; uploader?: string | null; created_at: string | null };
type PaginationLink = { url: string | null; label: string; active: boolean };
type Props = PageProps<{ media: { data: MediaRow[]; links: PaginationLink[] }; folders: string[]; filters: { folder?: string } }>;

function formatSize(bytes: number): string {
    if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1)} MB`;
    if (bytes >= 1024) return `${Math.round(bytes / 1024)} KB`;
    return `${bytes} B`;
}

export default function MediaIndex({ media, folders, filters }: Props) {
    const { auth } = usePage<PageProps>().props;
    const can = (permission: string) => auth.user?.permissions?.includes(permission);
    const formRef = useRef<HTMLFormElement>(null);
    const [fileName, setFileName] = useState<string>('Belum ada berkas dipilih.');
    const [processing, setProcessing] = useState(false);

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = event.currentTarget;
        setProcessing(true);

        router.post('/admin/media', new FormData(form), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                formRef.current?.reset();
                setFileName('Belum ada berkas dipilih.');
            },
            onFinish: () => setProcessing(false),
        });
    }

    function onFileChange(event: ChangeEvent<HTMLInputElement>) {
        setFileName(event.target.files?.[0]?.name ?? 'Belum ada berkas dipilih.');
    }

    return (
        <AppLayout title="Media">
            <Head title="Media" />
            <PageHeader title="Media" description="Unggah dan kelola aset media." />

            <div className="grid gap-6 xl:grid-cols-[320px_minmax(0,1fr)]">
                <div className="space-y-4">
                    {can('media.create') ? (
                        <form ref={formRef} onSubmit={submit} className="space-y-4 rounded-lg border bg-background p-5">
                            <p className="text-sm font-medium">Unggah media</p>
                            <div>
                                <label htmlFor="file" className="mb-1 block text-sm font-medium">Berkas</label>
                                <input id="file" name="file" type="file" onChange={onFileChange} required className="w-full rounded-md border px-3 py-2 text-sm" accept="image/*,application/pdf,video/mp4,video/webm" />
                                <p className="mt-1 text-xs text-muted-foreground">{fileName}</p>
                            </div>
                            <div>
                                <label htmlFor="folder" className="mb-1 block text-sm font-medium">Folder</label>
                                <input id="folder" name="folder" defaultValue={filters.folder ?? ''} placeholder="mis. artikel" className="w-full rounded-md border px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label htmlFor="alt" className="mb-1 block text-sm font-medium">Alt text</label>
                                <input id="alt" name="alt" className="w-full rounded-md border px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label htmlFor="caption" className="mb-1 block text-sm font-medium">Caption</label>
                                <input id="caption" name="caption" className="w-full rounded-md border px-3 py-2 text-sm" />
                            </div>
                            <button type="submit" disabled={processing} className="inline-flex rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">
                                Unggah
                            </button>
                        </form>
                    ) : null}

                    <div className="rounded-lg border bg-background p-5">
                        <p className="mb-2 text-sm font-medium">Folder</p>
                        <div className="space-y-1 text-sm">
                            <Link href="/admin/media" className={`block rounded-md px-2 py-1.5 ${!filters.folder ? 'bg-muted font-medium' : 'hover:bg-muted'}`}>
                                Semua media
                            </Link>
                            {folders.map((folder) => (
                                <Link key={folder} href={`/admin/media?folder=${encodeURIComponent(folder)}`} className={`block rounded-md px-2 py-1.5 ${filters.folder === folder ? 'bg-muted font-medium' : 'hover:bg-muted'}`}>
                                    {folder}
                                </Link>
                            ))}
                            {folders.length === 0 ? <p className="text-muted-foreground">Belum ada folder.</p> : null}
                        </div>
                    </div>
                </div>

                <div className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {media.data.map((item) => (
                            <div key={item.id} className="overflow-hidden rounded-lg border bg-background">
                                <div className="flex h-40 items-center justify-center bg-muted/40">
                                    {item.mime_type.startsWith('image/') ? (
                                        <img src={item.url} alt={item.alt ?? item.original_name} className="h-full w-full object-cover" />
                                    ) : (
                                        <span className="px-3 text-center text-xs text-muted-foreground">{item.mime_type}</span>
                                    )}
                                </div>
                                <div className="space-y-1 p-3">
                                    <p className="truncate text-sm font-medium" title={item.original_name}>{item.original_name}</p>
                                    <p className="text-xs text-muted-foreground">{formatSize(item.size)} Â· {item.folder || 'root'}</p>
                                    <div className="flex items-center justify-between pt-1 text-xs">
                                        <a href={item.url} target="_blank" rel="noreferrer" className="underline underline-offset-4">Buka</a>
                                        {can('media.delete') ? (
                                            <button type="button" className="text-red-600 underline underline-offset-4" onClick={() => { if (confirm('Hapus media ini?')) router.delete(`/admin/media/${item.id}`, { preserveScroll: true }); }}>
                                                Hapus
                                            </button>
                                        ) : null}
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>

                    {media.data.length === 0 ? <div className="rounded-lg border bg-background p-8 text-center text-sm text-muted-foreground">Belum ada media di folder ini.</div> : null}

                    {media.links.length > 3 ? (
                        <div className="flex flex-wrap gap-2">
                            {media.links.map((link, index) => link.url ? (
                                <Link key={`${link.label}-${index}`} href={link.url} preserveScroll className={`rounded-md border px-3 py-1.5 text-sm ${link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'}`} dangerouslySetInnerHTML={{ __html: link.label }} />
                            ) : (
                                <span key={`${link.label}-${index}`} className="rounded-md border px-3 py-1.5 text-sm text-muted-foreground" dangerouslySetInnerHTML={{ __html: link.label }} />
                            ))}
                        </div>
                    ) : null}
                </div>
            </div>
        </AppLayout>
    );
}

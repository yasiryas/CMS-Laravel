import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';
import SelectField from '@/components/admin/select-field';
import type { PageProps } from '@/types';

type Taxonomy = { id: number; name: string; handle: string; hierarchical: boolean; terms_count: number };
type Term = { id: number; name: string; slug: string; taxonomy?: string; taxonomy_id: number };
type Props = PageProps<{ taxonomies: Taxonomy[]; terms: Term[] }>;

export default function TaxonomiesIndex({ taxonomies, terms }: Props) {
    const form = useForm({ taxonomy_id: taxonomies[0]?.id ?? '', name: '', slug: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/admin/taxonomies/terms', { onSuccess: () => form.reset('name', 'slug') });
    }

    return (
        <AppLayout title="Kategori & Tag">
            <Head title="Kategori & Tag" />
            <PageHeader title="Kategori & Tag" description="Kelola term untuk pengelompokan konten." />

            <div className="grid gap-6 xl:grid-cols-[360px_minmax(0,1fr)]">
                <form onSubmit={submit} className="space-y-4 rounded-lg border bg-background p-6">
                    <div>
                        <label id="taxonomy_id-label" className="mb-1 block text-sm font-medium" htmlFor="taxonomy_id">Taksonomi</label>
                        <SelectField
                            id="taxonomy_id"
                            labelId="taxonomy_id-label"
                            value={form.data.taxonomy_id}
                            options={taxonomies.map((taxonomy) => ({ value: taxonomy.id, label: taxonomy.name }))}
                            onChange={(value) => form.setData('taxonomy_id', Number(value))}
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="name">Nama</label>
                        <input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" required />
                        {form.errors.name ? <p className="mt-1 text-sm text-red-600">{form.errors.name}</p> : null}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="slug">Slug</label>
                        <input id="slug" value={form.data.slug} onChange={(e) => form.setData('slug', e.target.value)} className="w-full rounded-md border px-3 py-2 text-sm" />
                    </div>
                    <button type="submit" disabled={form.processing} className="inline-flex rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60">Tambah term</button>
                </form>

                <div className="overflow-x-auto rounded-lg border bg-background">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Nama</th>
                                <th className="px-4 py-3 font-medium">Slug</th>
                                <th className="px-4 py-3 font-medium">Taksonomi</th>
                                <th className="px-4 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {terms.map((term) => (
                                <tr key={term.id} className="border-b last:border-0">
                                    <td className="px-4 py-3">{term.name}</td>
                                    <td className="px-4 py-3 text-muted-foreground">{term.slug}</td>
                                    <td className="px-4 py-3 text-muted-foreground">{term.taxonomy}</td>
                                    <td className="px-4 py-3">
                                        <button type="button" className="text-red-600 underline underline-offset-4" onClick={() => { if (confirm('Hapus term ini?')) router.delete(`/admin/taxonomies/terms/${term.id}`); }}>Hapus</button>
                                    </td>
                                </tr>
                            ))}
                            {terms.length === 0 ? <tr><td className="px-4 py-8 text-center text-muted-foreground" colSpan={4}>Belum ada term.</td></tr> : null}
                        </tbody>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}

import type { PageProps } from '@/types';
import { Head } from '@inertiajs/react';
import AppLayout from '@/components/admin/app-layout';
import PageHeader from '@/components/admin/page-header';

type Row = {
    id: number;
    action: string;
    description: string;
    subject_type: string | null;
    subject_id: number | null;
    user: { name: string; email: string } | null;
    ip_address: string | null;
    created_at: string | null;
};

type Props = PageProps<{ logs: { data: Row[] } }>;

export default function ActivityLogIndex({ logs }: Props) {
    return (
        <AppLayout title="Activity Log">
            <Head title="Activity Log" />
            <PageHeader title="Activity Log" description="Jejak aksi admin." />

            <div className="overflow-x-auto rounded-lg border bg-background">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left">
                        <tr>
                            <th className="px-4 py-3 font-medium">Waktu</th>
                            <th className="px-4 py-3 font-medium">User</th>
                            <th className="px-4 py-3 font-medium">Aksi</th>
                            <th className="px-4 py-3 font-medium">Deskripsi</th>
                            <th className="px-4 py-3 font-medium">Subjek</th>
                            <th className="px-4 py-3 font-medium">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        {logs.data.map((log) => (
                            <tr key={log.id} className="border-b align-top last:border-0">
                                <td className="px-4 py-3 text-muted-foreground whitespace-nowrap">{log.created_at ?? '-'}</td>
                                <td className="px-4 py-3">
                                    <div>{log.user?.name ?? 'Sistem'}</div>
                                    <div className="text-xs text-muted-foreground">{log.user?.email ?? ''}</div>
                                </td>
                                <td className="px-4 py-3"><span className="rounded bg-muted px-2 py-1 text-xs">{log.action}</span></td>
                                <td className="px-4 py-3">{log.description}</td>
                                <td className="px-4 py-3 text-muted-foreground">{log.subject_type ? `${log.subject_type} #${log.subject_id ?? ''}` : '-'}</td>
                                <td className="px-4 py-3 text-muted-foreground">{log.ip_address ?? '-'}</td>
                            </tr>
                        ))}
                        {logs.data.length === 0 ? (
                            <tr><td className="px-4 py-8 text-center text-muted-foreground" colSpan={6}>Belum ada aktivitas.</td></tr>
                        ) : null}
                    </tbody>
                </table>
            </div>
        </AppLayout>
    );
}
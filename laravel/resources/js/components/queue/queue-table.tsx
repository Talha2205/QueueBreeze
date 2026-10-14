import { QueueStatusBadge } from '@/components/queue/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { cn } from '@/lib/utils';
import { type QueueStatus } from '@/types';
import { Link, router } from '@inertiajs/react';
import { CheckCircle2, Printer, Star } from 'lucide-react';
import { useState } from 'react';

export interface QueueRow {
    id: number;
    position: number | null;
    token_number: string;
    patient_name: string;
    phone: string | null;
    status: QueueStatus;
    source: 'ONLINE' | 'WALK_IN';
    is_priority: boolean;
    priority_reason: string | null;
    checked_in: boolean;
    joined_at: string;
}

type Action = { action: string; label: string; primary?: boolean };

const ACTIONS: Partial<Record<QueueStatus, Action[]>> = {
    WAITING: [
        { action: 'call', label: 'Call', primary: true },
        { action: 'skip', label: 'Skip' },
        { action: 'cancel', label: 'Cancel' },
    ],
    CALLED: [
        { action: 'start', label: 'Start', primary: true },
        { action: 'skip', label: 'No-show' },
        { action: 'cancel', label: 'Cancel' },
    ],
    IN_PROGRESS: [{ action: 'complete', label: 'Complete', primary: true }],
    SKIPPED: [{ action: 'recall', label: 'Recall' }],
};

export function QueueTable({ rows }: { rows: QueueRow[] }) {
    // Lock every row action while one is in flight, so a double click cannot act twice.
    const [busy, setBusy] = useState(false);
    const act = (row: QueueRow, action: string) => {
        if (busy || (action === 'cancel' && !confirm(`Cancel token ${row.token_number}?`))) return;
        router.post(`/entries/${row.id}/${action}`, {}, { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) });
    };

    if (rows.length === 0) {
        return <p className="text-muted-foreground py-12 text-center text-sm">No patients yet today.</p>;
    }

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead className="w-10">#</TableHead>
                    <TableHead>Token</TableHead>
                    <TableHead>Patient</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Source</TableHead>
                    <TableHead>Joined</TableHead>
                    <TableHead className="text-right">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.map((row) => (
                    <TableRow
                        key={row.id}
                        className={cn(
                            (row.status === 'COMPLETED' || row.status === 'CANCELLED') && 'opacity-55',
                            row.status === 'IN_PROGRESS' && 'bg-violet-50/60 dark:bg-violet-950/30',
                            row.status === 'CALLED' && 'bg-amber-50/60 dark:bg-amber-950/30',
                        )}
                    >
                        <TableCell className="text-muted-foreground tabular-nums">{row.position ?? ''}</TableCell>
                        <TableCell className="font-mono text-base font-bold">{row.token_number}</TableCell>
                        <TableCell>
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="font-medium">{row.patient_name}</span>
                                {row.is_priority && (
                                    <Badge variant="outline" className="gap-1 border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-300" title={row.priority_reason ?? undefined}>
                                        <Star className="size-3" /> Priority
                                    </Badge>
                                )}
                                {row.checked_in && (
                                    <span className="inline-flex items-center gap-1 text-xs font-medium text-emerald-700 dark:text-emerald-400">
                                        <CheckCircle2 className="size-3.5" /> checked in
                                    </span>
                                )}
                            </div>
                            {row.phone && <div className="text-muted-foreground text-xs">{row.phone}</div>}
                        </TableCell>
                        <TableCell>
                            <QueueStatusBadge status={row.status} />
                        </TableCell>
                        <TableCell className="text-muted-foreground">{row.source === 'WALK_IN' ? 'Walk-in' : 'Online'}</TableCell>
                        <TableCell className="text-muted-foreground tabular-nums">{row.joined_at}</TableCell>
                        <TableCell>
                            <div className="flex flex-wrap justify-end gap-1.5">
                                {(ACTIONS[row.status] ?? []).map(({ action, label, primary }) => (
                                    <Button key={action} size="sm" variant={primary ? 'default' : 'outline'} disabled={busy} onClick={() => act(row, action)}>
                                        {label}
                                    </Button>
                                ))}
                                {(row.status === 'WAITING' || row.status === 'CALLED') && !row.checked_in && (
                                    <Button size="sm" variant="outline" disabled={busy} onClick={() => act(row, 'check-in')}>
                                        Check in
                                    </Button>
                                )}
                                {row.status === 'WAITING' && !row.is_priority && (
                                    <Button size="sm" variant="outline" asChild>
                                        <Link href={`/entries/${row.id}/priority`}>Priority</Link>
                                    </Button>
                                )}
                                <Button size="sm" variant="ghost" asChild title="Token slip">
                                    <Link href={`/entries/${row.id}/slip`}>
                                        <Printer className="size-4" />
                                    </Link>
                                </Button>
                            </div>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}

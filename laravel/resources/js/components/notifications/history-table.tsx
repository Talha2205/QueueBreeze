import { ChannelBadge } from '@/components/notifications/channel-badge';
import { NotificationStatusBadge } from '@/components/notifications/status-badge';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { type NotificationLogRow, type Paginated } from '@/types';
import { router } from '@inertiajs/react';
import { RotateCw } from 'lucide-react';
import { useState } from 'react';

export interface HistoryFilters {
    channel?: string;
    status?: string;
    date?: string;
}

const TYPE_LABELS: Record<NotificationLogRow['type'], string> = {
    JOINED: 'Joined',
    APPROACHING: 'Approaching',
    CALLED: 'Called',
    MANUAL: 'Manual',
};

const timeFormat = new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

export function HistoryTable({ logs, filters }: { logs: Paginated<NotificationLogRow>; filters: HistoryFilters }) {
    const applyFilter = (key: keyof HistoryFilters, value: string) => {
        const next = { ...filters, [key]: value === 'all' ? undefined : value };
        router.get(route('notifications.index'), next as Record<string, string>, { preserveState: true, preserveScroll: true, replace: true });
    };

    const [resending, setResending] = useState<number | null>(null);
    const resend = (id: number) =>
        router.post(route('notifications.resend', id), {}, { preserveScroll: true, onStart: () => setResending(id), onFinish: () => setResending(null) });

    return (
        <Card>
            <CardHeader className="gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div className="space-y-1.5">
                    <CardTitle>Delivery history</CardTitle>
                    <CardDescription>{logs.total} message{logs.total === 1 ? '' : 's'} · statuses refresh automatically</CardDescription>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Select value={filters.channel ?? 'all'} onValueChange={(v) => applyFilter('channel', v)}>
                        <SelectTrigger className="w-32" aria-label="Filter by channel">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All channels</SelectItem>
                            <SelectItem value="SMS">SMS</SelectItem>
                            <SelectItem value="WHATSAPP">WhatsApp</SelectItem>
                            <SelectItem value="PUSH">Push</SelectItem>
                        </SelectContent>
                    </Select>
                    <Select value={filters.status ?? 'all'} onValueChange={(v) => applyFilter('status', v)}>
                        <SelectTrigger className="w-32" aria-label="Filter by status">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All statuses</SelectItem>
                            <SelectItem value="QUEUED">Queued</SelectItem>
                            <SelectItem value="SENT">Sent</SelectItem>
                            <SelectItem value="FAILED">Failed</SelectItem>
                        </SelectContent>
                    </Select>
                    <Input type="date" className="w-40" aria-label="Filter by date" value={filters.date ?? ''} onChange={(e) => applyFilter('date', e.target.value || 'all')} />
                </div>
            </CardHeader>
            <CardContent className="space-y-4">
                {logs.data.length === 0 ? (
                    <p className="text-muted-foreground py-10 text-center text-sm">No messages match these filters yet.</p>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Time</TableHead>
                                <TableHead>Channel</TableHead>
                                <TableHead>Recipient</TableHead>
                                <TableHead className="w-full">Message</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {logs.data.map((log) => (
                                <TableRow key={log.id}>
                                    <TableCell className="text-muted-foreground whitespace-nowrap tabular-nums">{timeFormat.format(new Date(log.created_at))}</TableCell>
                                    <TableCell>
                                        <ChannelBadge channel={log.channel} />
                                    </TableCell>
                                    <TableCell className="whitespace-nowrap">
                                        {log.token_number ? (
                                            <div>
                                                <span className="font-mono font-semibold">{log.token_number}</span> {log.patient_name}
                                            </div>
                                        ) : null}
                                        <div className="text-muted-foreground font-mono text-xs">{log.recipient}</div>
                                    </TableCell>
                                    <TableCell className="max-w-md">
                                        <p className="line-clamp-2" title={log.body}>
                                            {log.body}
                                        </p>
                                        <p className="text-muted-foreground mt-0.5 text-xs">
                                            {TYPE_LABELS[log.type]}
                                            {log.sent_by ? ` · by ${log.sent_by}` : ''}
                                        </p>
                                    </TableCell>
                                    <TableCell>
                                        <NotificationStatusBadge status={log.status} title={log.provider_response} />
                                        {log.status === 'FAILED' && log.provider_response && (
                                            <p className="text-destructive mt-1 max-w-48 truncate text-xs" title={log.provider_response}>
                                                {log.provider_response}
                                            </p>
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        {log.status === 'FAILED' && (
                                            <Button size="sm" variant="outline" disabled={resending !== null} onClick={() => resend(log.id)}>
                                                <RotateCw className="size-3.5" />
                                                Resend
                                            </Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
                <Pagination links={logs.links} />
            </CardContent>
        </Card>
    );
}

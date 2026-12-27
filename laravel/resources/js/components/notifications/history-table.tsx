import { ChannelBadge } from '@/components/notifications/channel-badge';
import { NOTIFICATION_STATUS_LABELS, NotificationStatusBadge } from '@/components/notifications/status-badge';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { dateLocale, ltr, tr } from '@/lib/tr';
import { NOTIFICATION_TYPE_LABELS, type NotificationLogRow, type NotificationStatus, type Paginated } from '@/types';
import { router } from '@inertiajs/react';
import { Inbox, RotateCw } from 'lucide-react';
import { useState } from 'react';

export interface HistoryFilters {
    channel?: string;
    status?: string;
    date?: string;
}

const formatTime = (iso: string) =>
    new Intl.DateTimeFormat(dateLocale(), { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date(iso));

export function HistoryTable({ logs, filters }: { logs: Paginated<NotificationLogRow>; filters: HistoryFilters }) {
    const applyFilter = (key: keyof HistoryFilters, value: string) => {
        const next = { ...filters, [key]: value === 'all' ? undefined : value };
        router.get(route('notifications.index'), next as Record<string, string>, { preserveState: true, preserveScroll: true, replace: true });
    };

    const [resending, setResending] = useState<number | null>(null);
    const resend = (id: number) =>
        router.post(
            route('notifications.resend', id),
            {},
            { preserveScroll: true, onStart: () => setResending(id), onFinish: () => setResending(null) },
        );

    return (
        <Card className="gap-0 overflow-hidden">
            <CardHeader className="gap-4 border-b pb-5 sm:flex-row sm:items-end sm:justify-between sm:space-y-0">
                <div className="space-y-1.5">
                    <CardTitle>{tr('Delivery history')}</CardTitle>
                    <CardDescription>
                        <span className="text-foreground font-medium tabular-nums">{logs.total}</span>{' '}
                        {tr('message{0} · statuses refresh automatically', logs.total === 1 ? '' : 's')}
                    </CardDescription>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Select value={filters.channel ?? 'all'} onValueChange={(v) => applyFilter('channel', v)}>
                        <SelectTrigger className="w-36" aria-label={tr('Filter by channel')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{tr('All channels')}</SelectItem>
                            <SelectItem value="SMS">{tr('SMS')}</SelectItem>
                            <SelectItem value="WHATSAPP">{tr('WhatsApp')}</SelectItem>
                            <SelectItem value="PUSH">{tr('Push')}</SelectItem>
                        </SelectContent>
                    </Select>
                    <Select value={filters.status ?? 'all'} onValueChange={(v) => applyFilter('status', v)}>
                        <SelectTrigger className="w-40" aria-label={tr('Filter by status')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{tr('All statuses')}</SelectItem>
                            {(Object.keys(NOTIFICATION_STATUS_LABELS) as NotificationStatus[]).map((status) => (
                                <SelectItem key={status} value={status}>
                                    {NOTIFICATION_STATUS_LABELS[status]}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Input
                        type="date"
                        className="w-40"
                        aria-label={tr('Filter by date')}
                        value={filters.date ?? ''}
                        onChange={(e) => applyFilter('date', e.target.value || 'all')}
                    />
                </div>
            </CardHeader>
            <CardContent className="p-0">
                {logs.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 px-6 py-16 text-center">
                        <div className="bg-accent text-accent-foreground flex size-11 items-center justify-center rounded-full">
                            <Inbox className="size-5" />
                        </div>
                        <div>
                            <p className="font-medium">{tr('No messages match these filters yet')}</p>
                            <p className="text-muted-foreground mt-1 text-sm">
                                {tr('Messages appear here as patients join, get close to their turn, or are called.')}
                            </p>
                        </div>
                    </div>
                ) : (
                    <Table className="[&_td]:px-3 [&_td]:py-3 [&_th]:px-3 [&_tr>*:first-child]:ps-6 [&_tr>*:last-child]:pe-6">
                        <TableHeader className="bg-muted/50">
                            <TableRow className="hover:bg-transparent">
                                <TableHead>{tr('Time')}</TableHead>
                                <TableHead>{tr('Channel')}</TableHead>
                                <TableHead>{tr('Recipient')}</TableHead>
                                <TableHead className="w-full">{tr('Message')}</TableHead>
                                <TableHead>{tr('Status')}</TableHead>
                                <TableHead />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {logs.data.map((log) => (
                                <TableRow key={log.id}>
                                    <TableCell className="text-muted-foreground whitespace-nowrap tabular-nums">
                                        {formatTime(log.created_at)}
                                    </TableCell>
                                    <TableCell>
                                        <ChannelBadge channel={log.channel} />
                                    </TableCell>
                                    <TableCell className="whitespace-nowrap">
                                        {log.token_number ? (
                                            <div className="flex items-center gap-2">
                                                <span className="bg-accent text-accent-foreground font-display rounded-md px-1.5 py-0.5 text-xs font-bold tabular-nums">
                                                    {log.token_number}
                                                </span>
                                                <span className="font-medium">{log.patient_name}</span>
                                            </div>
                                        ) : null}
                                        <div className="text-muted-foreground mt-0.5 text-xs tabular-nums">{ltr(log.recipient)}</div>
                                    </TableCell>
                                    <TableCell className="max-w-md">
                                        <p className="line-clamp-2" title={log.body}>
                                            {log.body}
                                        </p>
                                        <p className="text-muted-foreground mt-0.5 text-xs">
                                            {tr(NOTIFICATION_TYPE_LABELS[log.type])}
                                            {log.sent_by ? tr(' · by {0}', log.sent_by) : ''}
                                            {log.attempts > 1 ? tr(' · {0} attempts', log.attempts) : ''}
                                        </p>
                                    </TableCell>
                                    <TableCell>
                                        <NotificationStatusBadge status={log.status} title={log.provider_response} loggedOnly={log.logged_only} />
                                        {log.status === 'FAILED' && log.provider_response && (
                                            <p className="text-destructive mt-1 max-w-48 truncate text-xs" title={log.provider_response}>
                                                {log.provider_response}
                                            </p>
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        {log.status === 'FAILED' && log.channel !== 'WHATSAPP' && (
                                            <Button size="sm" variant="outline" disabled={resending !== null} onClick={() => resend(log.id)}>
                                                <RotateCw className="size-3.5" />
                                                {tr('Retry')}
                                            </Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
                {logs.links.length > 3 && (
                    <div className="border-t px-6 py-4">
                        <Pagination links={logs.links} />
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

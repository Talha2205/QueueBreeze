import { StatCard } from '@/components/dashboard/stat-card';
import { channelLabel } from '@/components/notifications/channel-badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { tr } from '@/lib/tr';
import { type NotificationChannel, type NotificationStatus } from '@/types';
import { Head, router } from '@inertiajs/react';
import { CheckCircle2, Clock, Footprints, Star, Ticket, XCircle } from 'lucide-react';

interface Summary {
    total: number;
    served: number;
    walkIns: number;
    online: number;
    priority: number;
    skipped: number;
    cancelled: number;
    avgWaitMinutes: number | null;
    avgConsultationMinutes: number | null;
}

interface Props {
    date: string;
    summary: Summary;
    byDoctor: { doctor_name: string; summary: Summary }[];
    byHour: { hour: number; total: number }[];
    notifications: Partial<Record<NotificationChannel, Partial<Record<NotificationStatus, number>>>>;
}

const minutes = (value: number | null) => (value === null ? '—' : tr('{0} min', value));

export default function Reports({ date, summary, byDoctor, byHour, notifications }: Props) {
    const channels = Object.keys(notifications) as NotificationChannel[];

    return (
        <AppLayout breadcrumbs={[{ title: 'Reports', href: '/admin/reports' }]}>
            <Head title={tr('Reports')} />
            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <h1 className="text-2xl font-semibold tracking-tight">{tr('Daily report')}</h1>
                    <div className="grid gap-1.5">
                        <Label htmlFor="date">{tr('Date')}</Label>
                        <Input
                            id="date"
                            type="date"
                            className="w-44"
                            value={date}
                            onChange={(e) => e.target.value && router.get('/admin/reports', { date: e.target.value })}
                        />
                    </div>
                </div>

                <div className="grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <StatCard label={tr('Tokens')} value={summary.total} icon={Ticket} />
                    <StatCard label={tr('Served')} value={summary.served} icon={CheckCircle2} tone="success" />
                    <StatCard label={tr('Walk-ins')} value={summary.walkIns} icon={Footprints} />
                    <StatCard label={tr('Priority')} value={summary.priority} icon={Star} />
                    <StatCard label={tr('Skipped')} value={summary.skipped} icon={Clock} />
                    <StatCard label={tr('Cancelled')} value={summary.cancelled} icon={XCircle} tone={summary.cancelled > 0 ? 'danger' : 'default'} />
                </div>

                {byHour.length > 0 && <PatientsByHour rows={byHour} />}

                <div className="grid gap-4 lg:grid-cols-[2fr_1fr]">
                    <Card className="py-2">
                        <CardHeader className="px-4 pt-4">
                            <CardTitle>{tr('By doctor')}</CardTitle>
                        </CardHeader>
                        <CardContent className="px-2">
                            {byDoctor.length === 0 ? (
                                <p className="text-muted-foreground py-8 text-center text-sm">{tr('No tokens were issued on this day.')}</p>
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{tr('Doctor')}</TableHead>
                                            <TableHead className="text-end">{tr('Tokens')}</TableHead>
                                            <TableHead className="text-end">{tr('Served')}</TableHead>
                                            <TableHead className="text-end">{tr('Avg. wait')}</TableHead>
                                            <TableHead className="text-end">{tr('Avg. visit')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {byDoctor.map((row) => (
                                            <TableRow key={row.doctor_name}>
                                                <TableCell className="font-medium">{row.doctor_name}</TableCell>
                                                <TableCell className="text-end tabular-nums">{row.summary.total}</TableCell>
                                                <TableCell className="text-end tabular-nums">{row.summary.served}</TableCell>
                                                <TableCell className="text-end tabular-nums">{minutes(row.summary.avgWaitMinutes)}</TableCell>
                                                <TableCell className="text-end tabular-nums">{minutes(row.summary.avgConsultationMinutes)}</TableCell>
                                            </TableRow>
                                        ))}
                                        <TableRow className="font-semibold">
                                            <TableCell>{tr('All doctors')}</TableCell>
                                            <TableCell className="text-end tabular-nums">{summary.total}</TableCell>
                                            <TableCell className="text-end tabular-nums">{summary.served}</TableCell>
                                            <TableCell className="text-end tabular-nums">{minutes(summary.avgWaitMinutes)}</TableCell>
                                            <TableCell className="text-end tabular-nums">{minutes(summary.avgConsultationMinutes)}</TableCell>
                                        </TableRow>
                                    </TableBody>
                                </Table>
                            )}
                        </CardContent>
                    </Card>

                    <Card className="py-2">
                        <CardHeader className="px-4 pt-4">
                            <CardTitle>{tr('Notifications')}</CardTitle>
                        </CardHeader>
                        <CardContent className="px-2">
                            {channels.length === 0 ? (
                                <p className="text-muted-foreground py-8 text-center text-sm">{tr('No messages on this day.')}</p>
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{tr('Channel')}</TableHead>
                                            <TableHead className="text-end">{tr('Sent')}</TableHead>
                                            <TableHead className="text-end">{tr('Failed')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {channels.map((channel) => (
                                            <TableRow key={channel}>
                                                <TableCell className="font-medium">{channelLabel(channel)}</TableCell>
                                                <TableCell className="text-end tabular-nums">{notifications[channel]?.SENT ?? 0}</TableCell>
                                                <TableCell className="text-end tabular-nums">{notifications[channel]?.FAILED ?? 0}</TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}

/** 14 → "2 pm" */
const hourLabel = (hour: number) => tr(hour < 12 ? '{0} am' : '{0} pm', hour % 12 || 12);

/** When patients joined the queue, so admins can see the rush. */
function PatientsByHour({ rows }: { rows: Props['byHour'] }) {
    const peak = Math.max(...rows.map((row) => row.total));
    const busiest = rows.filter((row) => row.total === peak).map((row) => hourLabel(row.hour));

    return (
        <Card className="py-2">
            <CardHeader className="px-4 pt-4">
                <CardTitle>{tr('Patients by hour')}</CardTitle>
                <p className="text-muted-foreground text-sm">
                    {tr('Busiest: {0} ({1} {2} joined)', busiest.join(', '), peak, peak === 1 ? 'patient' : 'patients')}
                </p>
            </CardHeader>
            <CardContent className="overflow-x-auto px-4 pb-4">
                <ol className="flex items-end gap-2">
                    {rows.map((row) => (
                        <li key={row.hour} className="flex max-w-20 min-w-10 flex-1 flex-col items-center gap-1 text-xs tabular-nums">
                            <span className="font-semibold">{row.total}</span>
                            <span className="flex h-32 w-full items-end">
                                <span
                                    className="bg-primary min-h-0.5 w-full rounded-t"
                                    style={{ height: `${(row.total / peak) * 100}%`, opacity: row.total === peak ? 1 : 0.55 }}
                                />
                            </span>
                            <span className="text-muted-foreground whitespace-nowrap">{hourLabel(row.hour)}</span>
                        </li>
                    ))}
                </ol>
            </CardContent>
        </Card>
    );
}

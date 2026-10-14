import { DoctorCard, type DoctorSummary } from '@/components/dashboard/doctor-card';
import { StatCard } from '@/components/dashboard/stat-card';
import { ChannelBadge } from '@/components/notifications/channel-badge';
import { NotificationStatusBadge } from '@/components/notifications/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type NotificationLogRow, type SharedData } from '@/types';
import { Head, Link, usePage, usePoll } from '@inertiajs/react';
import { BellRing, CheckCircle2, Hourglass, MessageSquareWarning, Send, Stethoscope } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

interface Props {
    today: string;
    stats: { waiting: number; in_progress: number; completed: number; notifications_sent: number; notifications_failed: number };
    doctors: DoctorSummary[];
    recentNotifications: NotificationLogRow[];
}

const timeFormat = new Intl.DateTimeFormat(undefined, { hour: '2-digit', minute: '2-digit' });

export default function Dashboard({ today, stats, doctors, recentNotifications }: Props) {
    const { auth } = usePage<SharedData>().props;
    usePoll(10000);

    const dateLabel = new Intl.DateTimeFormat(undefined, { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(today + 'T00:00:00'));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">{auth.clinic?.name ?? 'Your clinic'}</h1>
                        <p className="text-muted-foreground text-sm">{dateLabel}</p>
                    </div>
                    <Button asChild>
                        <Link href="/notifications">
                            <Send className="size-4" /> Send a notification
                        </Link>
                    </Button>
                </div>

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <StatCard label="Waiting" value={stats.waiting} icon={Hourglass} tone="info" />
                    <StatCard label="With doctor" value={stats.in_progress} icon={Stethoscope} />
                    <StatCard label="Completed" value={stats.completed} icon={CheckCircle2} tone="success" />
                    <StatCard label="Messages sent" value={stats.notifications_sent} icon={BellRing} href="/notifications?status=SENT" />
                    <StatCard
                        label="Messages failed"
                        value={stats.notifications_failed}
                        icon={MessageSquareWarning}
                        tone={stats.notifications_failed > 0 ? 'danger' : 'default'}
                        href="/notifications?status=FAILED"
                    />
                </div>

                <section className="space-y-3">
                    <h2 className="text-lg font-semibold">Doctors today</h2>
                    {doctors.length === 0 ? (
                        <Card>
                            <CardContent className="text-muted-foreground py-8 text-center text-sm">
                                No active doctors yet.{' '}
                                {auth.user.role === 'admin' && (
                                    <Link href="/admin/doctors/create" className="text-foreground underline underline-offset-4">
                                        Add a doctor
                                    </Link>
                                )}
                            </CardContent>
                        </Card>
                    ) : (
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {doctors.map((doctor) => (
                                <DoctorCard key={doctor.id} doctor={doctor} />
                            ))}
                        </div>
                    )}
                </section>

                <Card>
                    <CardHeader className="flex-row items-center justify-between">
                        <div className="space-y-1.5">
                            <CardTitle>Recent notifications</CardTitle>
                            <CardDescription>SMS, WhatsApp and push messages sent to patients</CardDescription>
                        </div>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/notifications">View all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {recentNotifications.length === 0 ? (
                            <p className="text-muted-foreground py-6 text-center text-sm">No messages yet today.</p>
                        ) : (
                            <ul className="divide-y">
                                {recentNotifications.map((log) => (
                                    <li key={log.id} className="flex items-center gap-3 py-2.5">
                                        <ChannelBadge channel={log.channel} />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm">{log.body}</p>
                                            <p className="text-muted-foreground truncate text-xs">
                                                {log.token_number ? `${log.token_number} · ${log.patient_name}` : log.recipient} · {timeFormat.format(new Date(log.created_at))}
                                            </p>
                                        </div>
                                        <NotificationStatusBadge status={log.status} title={log.provider_response} />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

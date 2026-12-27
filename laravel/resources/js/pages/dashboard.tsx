import { DoctorCard, type DoctorSummary } from '@/components/dashboard/doctor-card';
import { StatCard } from '@/components/dashboard/stat-card';
import { ChannelBadge } from '@/components/notifications/channel-badge';
import { SmsGatewayBadge } from '@/components/notifications/sms-gateway-badge';
import { NotificationStatusBadge } from '@/components/notifications/status-badge';
import { WhatsAppPanel } from '@/components/notifications/whatsapp-panel';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useLiveReload } from '@/hooks/use-live-reload';
import AppLayout from '@/layouts/app-layout';
import { dateLocale, ltr, tr } from '@/lib/tr';
import { type BreadcrumbItem, type NotificationLogRow, type SharedData, type SmsGatewayStatus, type WhatsAppQueueRow } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, BellRing, CheckCircle2, Hourglass, MessageSquareWarning, Send, Stethoscope, UserPlus } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

interface Props {
    today: string;
    stats: { waiting: number; in_progress: number; completed: number; notifications_sent: number; notifications_failed: number };
    doctors: DoctorSummary[];
    recentNotifications: NotificationLogRow[];
    whatsappQueue: WhatsAppQueueRow[];
    smsGateway: SmsGatewayStatus;
}

const formatTime = (iso: string) => new Intl.DateTimeFormat(dateLocale(), { hour: '2-digit', minute: '2-digit' }).format(new Date(iso));

export default function Dashboard({ today, stats, doctors, recentNotifications, whatsappQueue, smsGateway }: Props) {
    const { auth } = usePage<SharedData>().props;
    useLiveReload();

    const dateLabel = new Intl.DateTimeFormat(dateLocale(), { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(today + 'T00:00:00'));
    const activeDoctors = doctors.filter((doctor) => doctor.is_available_today).length;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={tr('Dashboard')} />
            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <PageHeader
                    title={auth.clinic?.name ?? tr('Your clinic')}
                    description={
                        <>
                            {dateLabel}
                            {doctors.length > 0 && (
                                <>
                                    {' '}
                                    {tr('· {0} of {1} {2} taking tokens', activeDoctors, doctors.length, doctors.length === 1 ? 'doctor' : 'doctors')}
                                </>
                            )}
                        </>
                    }
                    actions={
                        <>
                            <SmsGatewayBadge status={smsGateway} />
                            <Button asChild>
                                <Link href="/notifications">
                                    <Send className="size-4" /> {tr('Send a notification')}
                                </Link>
                            </Button>
                        </>
                    }
                />

                <div className="grid grid-cols-2 gap-4 lg:grid-cols-5">
                    <StatCard label={tr('Waiting')} value={stats.waiting} icon={Hourglass} tone="info" />
                    <StatCard label={tr('With doctor')} value={stats.in_progress} icon={Stethoscope} />
                    <StatCard label={tr('Completed')} value={stats.completed} icon={CheckCircle2} tone="success" />
                    <StatCard label={tr('Messages sent')} value={stats.notifications_sent} icon={BellRing} href="/notifications?status=SENT" />
                    <div className="col-span-2 lg:col-span-1">
                        <StatCard
                            label={tr('Messages failed')}
                            value={stats.notifications_failed}
                            icon={MessageSquareWarning}
                            tone={stats.notifications_failed > 0 ? 'danger' : 'default'}
                            href="/notifications?status=FAILED"
                        />
                    </div>
                </div>

                <div className="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
                    <section className="space-y-4">
                        <div className="flex items-baseline justify-between gap-3">
                            <h2 className="text-lg font-semibold">{tr('Doctors today')}</h2>
                            <p className="text-muted-foreground text-sm">{tr('Updates every 10 seconds')}</p>
                        </div>
                        {doctors.length === 0 ? (
                            <Card className="flex flex-col items-center gap-3 px-6 py-12 text-center">
                                <div className="bg-accent text-accent-foreground flex size-11 items-center justify-center rounded-full">
                                    <Stethoscope className="size-5" />
                                </div>
                                <p className="font-medium">{tr('No active doctors yet')}</p>
                                <p className="text-muted-foreground max-w-sm text-sm">
                                    {tr('Doctors appear here with their live queue once an admin adds them.')}
                                </p>
                                {auth.user.role === 'admin' && (
                                    <Button asChild variant="outline" size="sm">
                                        <Link href="/admin/doctors/create">
                                            <UserPlus className="size-4" /> {tr('Add a doctor')}
                                        </Link>
                                    </Button>
                                )}
                            </Card>
                        ) : (
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">
                                {doctors.map((doctor) => (
                                    <DoctorCard key={doctor.id} doctor={doctor} />
                                ))}
                            </div>
                        )}
                    </section>

                    <aside className="flex flex-col gap-6 xl:sticky xl:top-22 xl:max-h-[calc(100svh-7rem)]">
                        <div className="shrink-0">
                            <WhatsAppPanel rows={whatsappQueue} />
                        </div>

                        <section className="flex min-h-56 flex-1 flex-col gap-3">
                            <div className="flex items-baseline justify-between gap-3">
                                <h2 className="text-lg font-semibold">{tr('Recent notifications')}</h2>
                                <Link
                                    href="/notifications"
                                    className="text-primary inline-flex items-center gap-1 text-sm font-medium hover:underline"
                                >
                                    {tr('View all')} <ArrowRight className="size-3.5 rtl:rotate-180" />
                                </Link>
                            </div>
                            <Card className="flex min-h-0 flex-1 flex-col overflow-hidden py-0">
                                {recentNotifications.length === 0 ? (
                                    <div className="flex flex-col items-center gap-2 px-6 py-12 text-center">
                                        <BellRing className="text-muted-foreground size-5" />
                                        <p className="text-muted-foreground text-sm">{tr('No messages yet today.')}</p>
                                    </div>
                                ) : (
                                    <ul className="max-h-[26rem] min-h-0 flex-1 divide-y overflow-y-auto overscroll-contain xl:max-h-none">
                                        {recentNotifications.map((log) => (
                                            <li key={log.id} className="flex items-start gap-3 px-4 py-2.5">
                                                <ChannelBadge channel={log.channel} iconOnly />
                                                <div className="min-w-0 flex-1">
                                                    <div className="flex items-center justify-between gap-2">
                                                        <p className="text-muted-foreground min-w-0 truncate text-xs">
                                                            {log.token_number ? (
                                                                <>
                                                                    <span className="font-display text-foreground font-semibold tabular-nums">
                                                                        {log.token_number}
                                                                    </span>{' '}
                                                                    · {log.patient_name}
                                                                </>
                                                            ) : (
                                                                ltr(log.recipient)
                                                            )}{' '}
                                                            · <span className="tabular-nums">{formatTime(log.created_at)}</span>
                                                        </p>
                                                        <NotificationStatusBadge
                                                            status={log.status}
                                                            title={log.provider_response}
                                                            loggedOnly={log.logged_only}
                                                        />
                                                    </div>
                                                    <p className="mt-0.5 truncate text-sm" title={log.body}>
                                                        {log.body}
                                                    </p>
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </Card>
                        </section>
                    </aside>
                </div>
            </div>
        </AppLayout>
    );
}

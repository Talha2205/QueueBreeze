import { TokenTicket } from '@/components/brand/token-ticket';
import { WhatsAppDock } from '@/components/notifications/whatsapp-dock';
import { PageHeader } from '@/components/page-header';
import { QueueTable, type QueueRow } from '@/components/queue/queue-table';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useLiveReload } from '@/hooks/use-live-reload';
import AppLayout from '@/layouts/app-layout';
import { localizeWait } from '@/lib/locale';
import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { type WhatsAppQueueRow } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Hourglass, Megaphone, Radio, Star, Timer, UserPlus, type LucideIcon } from 'lucide-react';
import { useState, type ReactNode } from 'react';

interface Props {
    doctor: { id: number; name: string; specialty: string | null; token_prefix: string; is_available_today: boolean };
    summary: { nowServing: string | null; waitingCount: number; waitText: string };
    rows: QueueRow[];
    whatsappQueue: WhatsAppQueueRow[];
}

export default function DoctorQueue({ doctor, summary, rows, whatsappQueue }: Props) {
    useLiveReload(['summary', 'rows', 'doctor', 'whatsappQueue']);

    // A second click while the first call is in flight would call the next patient too.
    const [calling, setCalling] = useState(false);
    const callNext = () =>
        router.post(
            `/doctors/${doctor.id}/call-next`,
            {},
            { preserveScroll: true, onStart: () => setCalling(true), onFinish: () => setCalling(false) },
        );

    const serving = summary.nowServing ? rows.find((row) => row.token_number === summary.nowServing) : undefined;
    const completed = rows.filter((row) => row.status === 'COMPLETED').length;

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: doctor.name, href: `/doctors/${doctor.id}/queue` },
            ]}
        >
            <Head title={tr('{0} · Queue', doctor.name)} />
            <div className={cn('flex flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8', whatsappQueue.length > 0 && 'pb-56 sm:pb-56 lg:pb-56')}>
                <PageHeader
                    title={doctor.name}
                    description={tr('{0} · tokens {1}001 onwards', doctor.specialty ?? tr('General'), doctor.token_prefix)}
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link href={`/doctors/${doctor.id}/walk-in`}>
                                    <UserPlus className="size-4" /> {tr('Walk-in')}
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href={`/doctors/${doctor.id}/walk-in?priority=1`}>
                                    <Star className="size-4" /> {tr('Priority patient')}
                                </Link>
                            </Button>
                            <Button onClick={callNext} disabled={calling || summary.waitingCount === 0}>
                                <Megaphone className="size-4" /> {tr('Call next')}
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-4 md:grid-cols-[18rem_minmax(0,1fr)]">
                    <TokenTicket
                        size="sm"
                        label={tr('Now serving')}
                        number={summary.nowServing ?? '—'}
                        caption={serving ? serving.patient_name : summary.nowServing ? 'With the doctor' : 'Call the first patient to begin'}
                        className="flex flex-col justify-center"
                    />
                    <Card className="grid grid-cols-1 divide-y lg:grid-cols-3 lg:divide-x lg:divide-y-0">
                        <SummaryCell icon={Hourglass} label={tr('Waiting')}>
                            <span className="font-display text-4xl leading-none font-bold tabular-nums">{summary.waitingCount}</span>
                            <span className="text-muted-foreground ms-1.5 text-sm">
                                {summary.waitingCount === 1 ? tr('patient') : tr('patients')}
                            </span>
                        </SummaryCell>
                        <SummaryCell icon={Timer} label={tr('Wait for a new token')}>
                            <span className="font-display text-2xl leading-tight font-semibold">{localizeWait(summary.waitText)}</span>
                        </SummaryCell>
                        <SummaryCell icon={Radio} label={tr('Online tokens')}>
                            <span
                                className={cn(
                                    'inline-flex items-center gap-2 rounded-full px-3 py-1 text-sm font-medium',
                                    doctor.is_available_today ? 'bg-success-soft text-success' : 'bg-muted text-muted-foreground',
                                )}
                            >
                                <span
                                    aria-hidden
                                    className={cn('size-2 rounded-full', doctor.is_available_today ? 'bg-success' : 'bg-muted-foreground/50')}
                                />
                                {doctor.is_available_today ? tr('Open to patients') : tr('Paused')}
                            </span>
                        </SummaryCell>
                    </Card>
                </div>

                <Card className="overflow-hidden">
                    <div className="flex flex-wrap items-baseline justify-between gap-2 border-b px-5 py-4">
                        <h2 className="text-lg font-semibold">{tr("Today's queue")}</h2>
                        <p className="text-muted-foreground text-sm">
                            {tr('{0} {1} · {2} completed', rows.length, rows.length === 1 ? 'token' : 'tokens', completed)}
                        </p>
                    </div>
                    <div className="px-2 pb-2">
                        <QueueTable rows={rows} />
                    </div>
                </Card>
            </div>
            <WhatsAppDock rows={whatsappQueue} />
        </AppLayout>
    );
}

function SummaryCell({ icon: Icon, label, children }: { icon: LucideIcon; label: string; children: ReactNode }) {
    return (
        <div className="flex flex-col justify-between gap-4 p-5">
            <p className="text-muted-foreground flex items-center gap-2 text-sm font-medium">
                <Icon className="size-4" /> {label}
            </p>
            <div className="flex items-baseline">{children}</div>
        </div>
    );
}

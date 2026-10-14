import { StatCard } from '@/components/dashboard/stat-card';
import { QueueTable, type QueueRow } from '@/components/queue/queue-table';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, router, usePoll } from '@inertiajs/react';
import { Hourglass, Megaphone, Star, Timer, UserPlus } from 'lucide-react';
import { useState } from 'react';

interface Props {
    doctor: { id: number; name: string; specialty: string | null; token_prefix: string; is_available_today: boolean };
    summary: { nowServing: string | null; waitingCount: number; waitText: string };
    rows: QueueRow[];
}

export default function DoctorQueue({ doctor, summary, rows }: Props) {
    usePoll(10000, { only: ['summary', 'rows', 'doctor'] });

    // A second click while the first call is in flight would call the next patient too.
    const [calling, setCalling] = useState(false);
    const callNext = () =>
        router.post(`/doctors/${doctor.id}/call-next`, {}, { preserveScroll: true, onStart: () => setCalling(true), onFinish: () => setCalling(false) });

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: doctor.name, href: `/doctors/${doctor.id}/queue` },
            ]}
        >
            <Head title={`${doctor.name} · Queue`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">{doctor.name}</h1>
                        <p className="text-muted-foreground text-sm">
                            {doctor.specialty ?? 'General'} · tokens {doctor.token_prefix}001+ · online tokens {doctor.is_available_today ? 'open' : 'paused'}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={`/doctors/${doctor.id}/walk-in`}>
                                <UserPlus className="size-4" /> Walk-in
                            </Link>
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href={`/doctors/${doctor.id}/walk-in?priority=1`}>
                                <Star className="size-4" /> Priority patient
                            </Link>
                        </Button>
                        <Button onClick={callNext} disabled={calling || summary.waitingCount === 0}>
                            <Megaphone className="size-4" /> Call next
                        </Button>
                    </div>
                </div>

                <div className="grid gap-3 sm:grid-cols-3">
                    <Card className="gap-0 py-0">
                        <CardContent className="flex items-center gap-4 p-4">
                            <div className="bg-primary text-primary-foreground flex h-10 min-w-10 items-center justify-center rounded-lg px-2 font-mono text-sm font-bold">
                                {summary.nowServing ?? '—'}
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Now serving</p>
                                <p className="font-semibold">{summary.nowServing ? `Token ${summary.nowServing}` : 'Nobody yet'}</p>
                            </div>
                        </CardContent>
                    </Card>
                    <StatCard label="Waiting" value={summary.waitingCount} icon={Hourglass} tone="info" />
                    <Card className="gap-0 py-0">
                        <CardContent className="flex items-center gap-4 p-4">
                            <div className="bg-muted flex size-10 items-center justify-center rounded-lg">
                                <Timer className="size-5" />
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Wait for a new token</p>
                                <p className="font-semibold">{summary.waitText}</p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <Card className="py-2">
                    <CardContent className="px-2">
                        <QueueTable rows={rows} />
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

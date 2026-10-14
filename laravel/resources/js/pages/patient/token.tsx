import { PushOptIn } from '@/components/patient/push-opt-in';
import { QueueStatusBadge } from '@/components/queue/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/public-layout';
import { listenForForegroundPush } from '@/lib/firebase';
import { cn } from '@/lib/utils';
import { type QueueStatus, type SharedData } from '@/types';
import { Head, router, usePage, usePoll } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { toast } from 'sonner';

interface TokenEntry {
    public_id: string;
    token_number: string;
    patient_name: string;
    doctor_name: string;
    clinic_name: string;
    status: QueueStatus;
    checked_in: boolean;
    queue_date: string;
    phone_masked: string | null;
    channel: 'SMS' | 'WHATSAPP' | null;
    has_push: boolean;
}

interface PatientStatus {
    position: number | null;
    ahead: number;
    waitText: string;
    nowServing: string | null;
}

const STEPS: [QueueStatus, string][] = [
    ['WAITING', 'Waiting'],
    ['CALLED', 'Called'],
    ['IN_PROGRESS', 'With doctor'],
    ['COMPLETED', 'Done'],
];

const MESSAGES: Partial<Record<QueueStatus, string>> = {
    IN_PROGRESS: 'You are with the doctor.',
    COMPLETED: 'Visit complete. Get well soon!',
    SKIPPED: 'You missed your call. Please see the front desk to be recalled.',
    CANCELLED: 'This token was cancelled.',
};

/** A short two-tone beep and a vibration, so patients notice when they are called. */
function alertCalled() {
    try {
        const audio = new AudioContext();
        [0, 0.25].forEach((offset, i) => {
            const oscillator = audio.createOscillator();
            oscillator.frequency.value = i === 0 ? 880 : 1175;
            oscillator.connect(audio.destination);
            oscillator.start(audio.currentTime + offset);
            oscillator.stop(audio.currentTime + offset + 0.18);
        });
    } catch {
        // Audio can be blocked until the page has been interacted with.
    }
    navigator.vibrate?.([200, 100, 200]);
}

export default function Token({ entry, status }: { entry: TokenEntry; status: PatientStatus }) {
    const { firebase } = usePage<SharedData>().props;
    const previousStatus = useRef(entry.status);
    const isQueued = entry.status === 'WAITING' || entry.status === 'CALLED';
    const isActive = isQueued || entry.status === 'IN_PROGRESS';

    usePoll(10000, { only: ['entry', 'status'] });

    useEffect(() => {
        if (entry.status === 'CALLED' && previousStatus.current !== 'CALLED') alertCalled();
        previousStatus.current = entry.status;
    }, [entry.status]);

    useEffect(() => {
        if (!firebase || !entry.has_push) return;
        let unsubscribe: (() => void) | undefined;
        listenForForegroundPush(firebase, (title, body) => toast.info(title, { description: body }))
            .then((stop) => (unsubscribe = stop))
            .catch(() => undefined);
        return () => unsubscribe?.();
    }, [firebase, entry.has_push]);

    const cancel = () => {
        if (confirm('Cancel your token? You will lose your place in line.')) {
            router.post(`/q/${entry.public_id}/cancel`, {}, { preserveScroll: true });
        }
    };

    const currentStep = STEPS.findIndex(([value]) => value === entry.status);
    const dateLabel = new Intl.DateTimeFormat(undefined, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }).format(
        new Date(entry.queue_date + 'T00:00:00'),
    );

    return (
        <PublicLayout>
            <Head title={`Token ${entry.token_number}`} />
            <div className="mx-auto flex max-w-md flex-col gap-4">
                <Card className="bg-primary text-primary-foreground gap-1 text-center">
                    <p className="text-sm tracking-wide uppercase opacity-80">Your token</p>
                    <p className="font-mono text-6xl font-bold tracking-tight">{entry.token_number}</p>
                    <p className="opacity-90">{entry.doctor_name}</p>
                </Card>

                {entry.status === 'CALLED' && (
                    <div className="animate-pulse rounded-xl border-2 border-amber-400 bg-amber-50 p-4 text-center text-amber-900 dark:bg-amber-950 dark:text-amber-200" role="alert">
                        <p className="text-xl font-bold">It's your turn!</p>
                        <p>Please go to {entry.doctor_name}'s room now.</p>
                    </div>
                )}

                <Card className="gap-4">
                    <CardContent className="space-y-5">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-sm font-medium">Status</span>
                            <QueueStatusBadge status={entry.status} />
                        </div>

                        <div className="bg-muted/60 rounded-lg p-4 text-center">
                            <p className="text-muted-foreground text-xs tracking-wide uppercase">Now serving</p>
                            <p className="font-mono text-3xl font-bold">{status.nowServing ?? '—'}</p>
                        </div>

                        {entry.status === 'WAITING' ? (
                            <div className="text-center">
                                {status.ahead === 0 ? (
                                    <p className="text-2xl font-semibold">You're next</p>
                                ) : (
                                    <>
                                        <p className="text-lg">
                                            <span className="text-3xl font-bold tabular-nums">{status.ahead}</span> {status.ahead === 1 ? 'person' : 'people'} ahead of you
                                        </p>
                                        <p className="text-muted-foreground mt-1">
                                            Estimated wait: <span className="text-foreground font-medium">{status.waitText}</span>
                                        </p>
                                    </>
                                )}
                            </div>
                        ) : (
                            MESSAGES[entry.status] && <p className="text-center text-lg">{MESSAGES[entry.status]}</p>
                        )}

                        {currentStep >= 0 && (
                            <ol className="grid grid-cols-4 gap-1 text-center text-xs">
                                {STEPS.map(([value, label], index) => (
                                    <li key={value} className="space-y-1.5">
                                        <div className={cn('h-1.5 rounded-full', index <= currentStep ? 'bg-primary' : 'bg-muted')} />
                                        <span className={cn(index === currentStep ? 'text-foreground font-semibold' : 'text-muted-foreground')}>{label}</span>
                                    </li>
                                ))}
                            </ol>
                        )}

                        {entry.checked_in && (
                            <p className="flex items-center justify-center gap-1.5 text-sm font-medium text-emerald-700 dark:text-emerald-400">
                                <CheckCircle2 className="size-4" /> Checked in at the clinic
                            </p>
                        )}
                    </CardContent>
                </Card>

                <p className="text-muted-foreground text-center text-sm">Bookmark this page or keep it open. It updates on its own and beeps when you are called.</p>

                {isActive && firebase && <PushOptIn config={firebase} publicId={entry.public_id} enabled={entry.has_push} />}

                {isActive && !entry.checked_in && (
                    <Card className="items-center gap-3 text-center">
                        <h2 className="font-semibold">Check in when you arrive</h2>
                        <img
                            className="size-48 rounded-md bg-white p-2"
                            src={`/q/${entry.public_id}/qr.png`}
                            alt={`Check-in QR code for token ${entry.token_number}`}
                        />
                        <p className="text-muted-foreground px-6 text-sm">Show this code at the front desk, or just tell them your token number.</p>
                    </Card>
                )}

                <Card>
                    <CardContent>
                        <dl className="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                            <dt className="text-muted-foreground">Name</dt>
                            <dd className="font-medium">{entry.patient_name}</dd>
                            <dt className="text-muted-foreground">Clinic</dt>
                            <dd className="font-medium">{entry.clinic_name}</dd>
                            {entry.phone_masked && (
                                <>
                                    <dt className="text-muted-foreground">Updates to</dt>
                                    <dd className="font-medium">
                                        {entry.phone_masked} ({entry.channel === 'WHATSAPP' ? 'WhatsApp' : 'SMS'})
                                    </dd>
                                </>
                            )}
                            <dt className="text-muted-foreground">Date</dt>
                            <dd className="font-medium">{dateLabel}</dd>
                        </dl>
                    </CardContent>
                </Card>

                {isQueued && (
                    <Button variant="outline" onClick={cancel}>
                        Cancel my token
                    </Button>
                )}
            </div>
        </PublicLayout>
    );
}

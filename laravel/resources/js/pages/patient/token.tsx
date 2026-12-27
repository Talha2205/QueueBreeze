import { TokenTicket } from '@/components/brand/token-ticket';
import { PushOptIn } from '@/components/patient/push-opt-in';
import { QueueStatusBadge } from '@/components/queue/status-badge';
import { Button } from '@/components/ui/button';
import { useLiveReload } from '@/hooks/use-live-reload';
import PublicLayout from '@/layouts/public-layout';
import { listenForForegroundPush } from '@/lib/firebase';
import { localizeWait, useLocale } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { type QueueStatus, type SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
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

const STEPS: QueueStatus[] = ['WAITING', 'CALLED', 'IN_PROGRESS', 'COMPLETED'];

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
    const { locale, t } = useLocale();
    const message = (t.token.messages as Partial<Record<QueueStatus, string>>)[entry.status];
    const previousStatus = useRef(entry.status);
    const isQueued = entry.status === 'WAITING' || entry.status === 'CALLED';
    const isActive = isQueued || entry.status === 'IN_PROGRESS';

    useLiveReload(['entry', 'status']);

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
        if (confirm(t.token.confirmCancel)) {
            router.post(`/q/${entry.public_id}/cancel`, {}, { preserveScroll: true });
        }
    };

    const currentStep = STEPS.indexOf(entry.status);
    const dateLabel = new Intl.DateTimeFormat(locale === 'ur' ? 'ur-PK' : undefined, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(entry.queue_date + 'T00:00:00'));

    return (
        <PublicLayout>
            <Head title={t.token.title(entry.token_number)} />

            {entry.status === 'CALLED' && (
                <div
                    className="bg-success text-success-foreground mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl p-5 shadow-lg"
                    role="alert"
                >
                    <p className="font-display text-2xl font-extrabold">{t.token.yourTurn}</p>
                    <p className="text-lg font-medium">{t.token.goTo(entry.doctor_name)}</p>
                </div>
            )}

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <section className="bg-card overflow-hidden rounded-2xl border shadow-xs">
                    <div className="grid gap-8 p-6 sm:p-8 md:grid-cols-[auto_1fr] md:items-center">
                        <TokenTicket
                            number={entry.token_number}
                            label={t.token.yourToken}
                            size="lg"
                            caption={entry.doctor_name}
                            className="md:w-72"
                        />

                        <div className="space-y-6">
                            <div className="flex items-center justify-between gap-3">
                                <p className="text-muted-foreground">{entry.clinic_name}</p>
                                <QueueStatusBadge status={entry.status} label={t.token.status[entry.status]} />
                            </div>

                            {entry.status === 'WAITING' ? (
                                status.ahead === 0 ? (
                                    <p className="font-display text-4xl font-extrabold tracking-tight">{t.token.next}</p>
                                ) : (
                                    <div>
                                        <p className="font-display text-4xl font-extrabold tracking-tight">
                                            <span className="text-primary tabular-nums">{status.ahead}</span> {t.token.ahead(status.ahead)}
                                        </p>
                                        <p className="text-muted-foreground mt-2 text-lg">
                                            {t.token.wait}{' '}
                                            <span className="text-foreground font-semibold">{localizeWait(status.waitText, locale)}</span>
                                        </p>
                                    </div>
                                )
                            ) : (
                                message && <p className="font-display text-3xl font-bold tracking-tight">{message}</p>
                            )}

                            <div className="bg-muted flex items-center justify-between rounded-xl px-5 py-4">
                                <span className="text-muted-foreground font-medium">{t.token.nowServing}</span>
                                <span className="font-display text-3xl font-extrabold tabular-nums">{status.nowServing ?? '—'}</span>
                            </div>
                        </div>
                    </div>

                    {currentStep >= 0 && (
                        <ol className="bg-background/60 grid grid-cols-4 gap-2 border-t px-6 py-5 text-center text-sm sm:px-8">
                            {STEPS.map((value, index) => (
                                <li key={value} className="space-y-2">
                                    <div className={cn('h-2 rounded-full', index <= currentStep ? 'bg-primary' : 'bg-border')} />
                                    <span className={cn(index === currentStep ? 'text-foreground font-semibold' : 'text-muted-foreground')}>
                                        {t.token.steps[index]}
                                    </span>
                                </li>
                            ))}
                        </ol>
                    )}

                    <p className="text-muted-foreground border-t px-6 py-4 text-sm sm:px-8">{t.token.keepOpen}</p>
                </section>

                <aside className="grid gap-4">
                    {isActive && firebase && <PushOptIn config={firebase} publicId={entry.public_id} enabled={entry.has_push} />}

                    {entry.checked_in ? (
                        <p className="bg-success-soft text-success flex items-center justify-center gap-2 rounded-xl p-3 text-sm font-semibold">
                            <CheckCircle2 className="size-4" /> {t.token.checkedIn}
                        </p>
                    ) : (
                        isActive && (
                            <div className="bg-card flex flex-col items-center gap-3 rounded-2xl border p-6 text-center shadow-xs">
                                <h2 className="font-bold">{t.token.checkIn}</h2>
                                <img
                                    className="size-44 rounded-lg border bg-white p-2"
                                    src={`/q/${entry.public_id}/qr.png`}
                                    alt={t.token.qrAlt(entry.token_number)}
                                />
                                <p className="text-muted-foreground text-sm">{t.token.qrText}</p>
                            </div>
                        )
                    )}

                    <dl className="bg-card grid grid-cols-[auto_1fr] gap-x-6 gap-y-3 rounded-2xl border p-6 text-sm shadow-xs">
                        <dt className="text-muted-foreground">{t.token.name}</dt>
                        <dd className="font-medium">{entry.patient_name}</dd>
                        {entry.phone_masked && (
                            <>
                                <dt className="text-muted-foreground">{t.token.alertTo}</dt>
                                <dd className="font-medium">
                                    <bdi dir="ltr">{entry.phone_masked}</bdi> ({entry.channel === 'WHATSAPP' ? 'WhatsApp' : 'SMS'})
                                </dd>
                            </>
                        )}
                        <dt className="text-muted-foreground">{t.token.date}</dt>
                        <dd className="font-medium">{dateLabel}</dd>
                    </dl>

                    {isQueued && (
                        <Button variant="outline" onClick={cancel} className="text-destructive hover:text-destructive">
                            {t.token.cancel}
                        </Button>
                    )}
                </aside>
            </div>
        </PublicLayout>
    );
}

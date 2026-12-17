import { TokenTicket } from '@/components/brand/token-ticket';
import { StatCard } from '@/components/dashboard/stat-card';
import { WhatsAppPanel } from '@/components/notifications/whatsapp-panel';
import { PageHeader } from '@/components/page-header';
import { QueueStatusBadge } from '@/components/queue/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useLiveReload } from '@/hooks/use-live-reload';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { xsrfToken } from '@/lib/xsrf';
import { type QueueStatus, type WhatsAppQueueRow } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, Footprints, Info, LoaderCircle, QrCode, Search, Star, Stethoscope, UserCheck } from 'lucide-react';
import { FormEventHandler, useRef, useState } from 'react';

interface Patient {
    id: number;
    token_number: string;
    patient_name: string;
    /** Masked, e.g. "+92 3XX XXXX567". */
    phone: string | null;
    doctor_id: number;
    doctor_name: string;
    status: QueueStatus;
    is_priority: boolean;
    checked_in: boolean;
    checked_in_at: string | null;
    position: number | null;
    wait_text: string | null;
}

interface CheckInResult {
    id: number;
    token_number: string;
    patient_name: string;
    already_checked_in: boolean;
}

interface Props {
    token: string;
    result: CheckInResult | null;
    patients: Patient[];
    whatsappQueue: WhatsAppQueueRow[];
}

const isQueued = (patient: Patient) => patient.status === 'WAITING' || patient.status === 'CALLED';
const isExpected = (patient: Patient) => isQueued(patient) && !patient.checked_in;

export default function CheckIn({ token, result, patients, whatsappQueue }: Props) {
    useLiveReload(['patients', 'whatsappQueue']);

    const [search, setSearch] = useState(token);
    const [last, setLast] = useState(result);
    const [error, setError] = useState<string | null>(null);
    const [checkingIn, setCheckingIn] = useState<string | null>(null);
    const input = useRef<HTMLInputElement>(null);

    const term = search.trim().toLowerCase();
    const matches = patients.filter(
        (patient) => patient.token_number.toLowerCase().includes(term) || patient.patient_name.toLowerCase().includes(term),
    );
    // People still to arrive come first: they are the ones reception is looking for.
    const visible = [...matches.filter(isExpected), ...matches.filter((patient) => !isExpected(patient))];

    const checkIn = async (tokenNumber: string) => {
        if (checkingIn) return;
        setCheckingIn(tokenNumber);
        setError(null);
        try {
            const response = await fetch('/check-in', {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
                body: JSON.stringify({ token: tokenNumber }),
            });
            if (response.status === 422) {
                setError((await response.json()).message);
                return;
            }
            if (!response.ok) throw new Error(String(response.status));

            setLast(await response.json());
            setSearch('');
            router.reload({ only: ['patients', 'whatsappQueue'] });
        } catch {
            setError('Could not check the patient in. Check the connection, or reload the page if you were signed out.');
        } finally {
            setCheckingIn(null);
            input.current?.focus();
        }
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (!term) return;

        const exact = patients.find((patient) => patient.token_number.toLowerCase() === term);
        const expected = matches.filter(isExpected);
        if (!exact && expected.length > 1) {
            setError('Several patients match. Press Check in next to the right one.');
            return;
        }
        // Anything unknown still goes to the server, which says exactly what is wrong with it.
        void checkIn((exact ?? expected[0])?.token_number ?? search.trim());
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Check-in', href: '/check-in' }]}>
            <Head title="Check-in" />
            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <PageHeader title="Check-in" description="Mark patients as arrived. This page updates by itself." />

                <Card className="border-t-token border-t-4 p-5 sm:p-6">
                    <form onSubmit={submit} className="grid gap-2">
                        <Label htmlFor="token">Token number or patient name</Label>
                        <div className="flex flex-col gap-3 sm:flex-row">
                            <div className="relative flex-1">
                                <Search className="text-muted-foreground pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2" />
                                <Input
                                    ref={input}
                                    id="token"
                                    autoFocus
                                    autoComplete="off"
                                    placeholder="A012 or Usman"
                                    className="h-12 pl-12 text-lg md:text-lg"
                                    value={search}
                                    onChange={(e) => {
                                        setSearch(e.target.value);
                                        setError(null);
                                    }}
                                    aria-invalid={error !== null}
                                    aria-describedby="check-in-help"
                                />
                            </div>
                            <Button type="submit" size="lg" className="h-12 px-8 text-base" disabled={checkingIn !== null || !term}>
                                {checkingIn ? <LoaderCircle className="size-5 animate-spin" /> : <UserCheck className="size-5" />} Check in
                            </Button>
                        </div>
                        <div id="check-in-help" aria-live="polite">
                            {error ? (
                                <p className="text-destructive flex items-center gap-2 text-sm font-medium">
                                    <AlertCircle className="size-4 shrink-0" /> {error}
                                </p>
                            ) : (
                                <p className="text-muted-foreground flex items-center gap-2 text-sm">
                                    <QrCode className="size-4 shrink-0" /> You can also scan the QR code on the patient's phone with any camera app.
                                </p>
                            )}
                        </div>
                    </form>
                </Card>

                <div className="grid gap-3 sm:grid-cols-3 sm:gap-4">
                    <StatCard label="Still to arrive" value={patients.filter(isExpected).length} icon={Footprints} />
                    <StatCard
                        label="Checked in, waiting"
                        value={patients.filter((patient) => isQueued(patient) && patient.checked_in).length}
                        icon={UserCheck}
                        tone="success"
                    />
                    <StatCard
                        label="With a doctor"
                        value={patients.filter((patient) => patient.status === 'IN_PROGRESS').length}
                        icon={Stethoscope}
                        tone="info"
                    />
                </div>

                <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
                    <Card className="order-2 overflow-hidden xl:order-1">
                        <div className="flex flex-wrap items-baseline justify-between gap-2 border-b px-5 py-4">
                            <h2 className="text-lg font-semibold">Today's patients</h2>
                            <p className="text-muted-foreground text-sm">
                                {term ? `${visible.length} of ${patients.length}` : `${patients.length} in all`}
                            </p>
                        </div>
                        {visible.length === 0 ? (
                            <p className="text-muted-foreground px-6 py-12 text-center text-sm">
                                {term
                                    ? `No open token matches “${search.trim()}”.`
                                    : 'No patients in line right now. New tokens appear here by themselves.'}
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {visible.map((patient) => (
                                    <PatientRow
                                        key={patient.id}
                                        patient={patient}
                                        highlighted={last?.id === patient.id}
                                        busy={checkingIn !== null}
                                        onCheckIn={() => checkIn(patient.token_number)}
                                    />
                                ))}
                            </ul>
                        )}
                    </Card>

                    <div className="order-1 grid min-w-0 gap-6 xl:order-2">
                        {last && <LastCheckIn result={last} patient={patients.find((patient) => patient.id === last.id)} />}
                        <WhatsAppPanel rows={whatsappQueue} />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

function PatientRow({ patient, highlighted, busy, onCheckIn }: { patient: Patient; highlighted: boolean; busy: boolean; onCheckIn: () => void }) {
    return (
        <li className={cn('flex flex-wrap items-center gap-x-4 gap-y-3 px-5 py-3.5 transition-colors', highlighted && 'bg-token-soft/60')}>
            <span className="font-display w-16 shrink-0 text-xl font-bold tracking-tight tabular-nums">{patient.token_number}</span>
            <div className="min-w-40 flex-1">
                <p className="flex flex-wrap items-center gap-2 font-medium">
                    {patient.patient_name}
                    {patient.is_priority && (
                        <Badge variant="outline" className="bg-destructive/10 text-destructive gap-1 border-transparent">
                            <Star className="size-3" /> Priority
                        </Badge>
                    )}
                </p>
                <p className="text-muted-foreground text-sm">
                    {patient.doctor_name}
                    {patient.phone && <span className="tabular-nums"> · {patient.phone}</span>}
                </p>
            </div>
            <div className="flex flex-col items-start gap-1 sm:w-40">
                <QueueStatusBadge status={patient.status} />
                {patient.position !== null && (
                    <span className="text-muted-foreground text-xs">
                        No. {patient.position} in line · {patient.wait_text}
                    </span>
                )}
            </div>
            <div className="ml-auto flex w-28 justify-end">
                {patient.checked_in ? (
                    <span className="text-success inline-flex items-center gap-1.5 text-sm font-medium tabular-nums">
                        <CheckCircle2 className="size-4" /> {patient.checked_in_at ?? 'Arrived'}
                    </span>
                ) : isExpected(patient) ? (
                    <Button size="sm" disabled={busy} onClick={onCheckIn} aria-label={`Check in ${patient.token_number}`}>
                        Check in
                    </Button>
                ) : (
                    <Button size="sm" variant="outline" asChild>
                        <Link href={`/doctors/${patient.doctor_id}/queue`}>Open queue</Link>
                    </Button>
                )}
            </div>
        </li>
    );
}

/** Position and wait come from the live list, so they keep moving after the check-in. */
function LastCheckIn({ result, patient }: { result: CheckInResult; patient?: Patient }) {
    const Icon = result.already_checked_in ? Info : CheckCircle2;

    return (
        <section aria-live="polite" className="space-y-3">
            <h2 className={cn('flex items-center gap-2 text-lg font-semibold', !result.already_checked_in && 'text-success')}>
                <Icon className="size-5" /> {result.already_checked_in ? 'Already checked in' : 'Checked in'}
            </h2>
            <TokenTicket
                size="sm"
                label={result.patient_name}
                number={result.token_number}
                caption={
                    patient?.position != null
                        ? `No. ${patient.position} in line · ${patient.wait_text}`
                        : patient?.status === 'IN_PROGRESS'
                          ? 'With the doctor'
                          : undefined
                }
            />
            {patient && (
                <Button variant="outline" className="w-full" asChild>
                    <Link href={`/doctors/${patient.doctor_id}/queue`}>Open {patient.doctor_name}'s queue</Link>
                </Button>
            )}
        </section>
    );
}

import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { SwitchField } from '@/components/switch-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowRight, EyeOff, LoaderCircle, Stethoscope } from 'lucide-react';
import { type FormEventHandler, type ReactNode } from 'react';
import { type AdminDoctor } from './index';

const VISIT_MINUTES = [5, 10, 15, 20, 30];

export default function DoctorForm({ doctor }: { doctor: AdminDoctor | null }) {
    const { data, setData, post, put, processing, errors, isDirty } = useForm({
        name: doctor?.name ?? '',
        specialty: doctor?.specialty ?? '',
        token_prefix: doctor?.token_prefix ?? '',
        avg_consultation_minutes: doctor?.avg_consultation_minutes ?? 10,
        is_available_today: doctor?.is_available_today ?? true,
        is_active: doctor?.is_active ?? true,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (doctor) put(`/admin/doctors/${doctor.id}`);
        else post('/admin/doctors');
    };

    const title = doctor ? tr('Edit {0}', doctor.name) : tr('Add a doctor');

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Doctors', href: '/admin/doctors' },
                { title, href: '#' },
            ]}
        >
            <Head title={title} />
            <form onSubmit={submit} className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <PageHeader
                    title={title}
                    description={tr('Who patients see, how tokens are numbered, and when they can be taken.')}
                    actions={
                        doctor?.is_active && (
                            <Button variant="outline" asChild>
                                <Link href={`/doctors/${doctor.id}/queue`}>
                                    {tr('Open queue')} <ArrowRight className="size-4 rtl:rotate-180" />
                                </Link>
                            </Button>
                        )
                    }
                />

                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="grid gap-6">
                        <Section title={tr('Doctor details')} description={tr('Shown to patients when they choose a doctor.')}>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="name">{tr('Doctor name')}</Label>
                                    <Input
                                        id="name"
                                        value={data.name}
                                        maxLength={120}
                                        onChange={(e) => setData('name', e.target.value)}
                                        placeholder={tr('Dr. Ayesha Khan')}
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="specialty">{tr('Specialty')}</Label>
                                    <Input
                                        id="specialty"
                                        value={data.specialty}
                                        maxLength={120}
                                        onChange={(e) => setData('specialty', e.target.value)}
                                        placeholder={tr('General Physician')}
                                    />
                                    <InputError message={errors.specialty} />
                                </div>
                            </div>
                        </Section>

                        <Section title={tr('Tokens and timing')} description={tr('Used to number tokens and estimate the wait.')}>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="token_prefix">{tr('Token prefix')}</Label>
                                    <Input
                                        id="token_prefix"
                                        maxLength={1}
                                        className="font-mono uppercase"
                                        value={data.token_prefix}
                                        onChange={(e) => setData('token_prefix', e.target.value.toUpperCase())}
                                        placeholder={tr('A')}
                                    />
                                    <p className="text-muted-foreground text-sm">{tr('One letter that no other doctor uses.')}</p>
                                    <InputError message={errors.token_prefix} />
                                </div>
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="avg_consultation_minutes">{tr('Avg. visit (minutes)')}</Label>
                                    <Input
                                        id="avg_consultation_minutes"
                                        type="number"
                                        min={1}
                                        max={240}
                                        value={data.avg_consultation_minutes || ''}
                                        onChange={(e) => setData('avg_consultation_minutes', Number(e.target.value))}
                                    />
                                    <div className="flex flex-wrap gap-1.5">
                                        {VISIT_MINUTES.map((minutes) => {
                                            const chosen = data.avg_consultation_minutes === minutes;
                                            return (
                                                <Button
                                                    key={minutes}
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    aria-pressed={chosen}
                                                    aria-label={tr('{0} min', minutes)}
                                                    className={cn(
                                                        'min-w-10 px-2.5 tabular-nums',
                                                        chosen && 'border-primary bg-accent text-accent-foreground',
                                                    )}
                                                    onClick={() => setData('avg_consultation_minutes', minutes)}
                                                >
                                                    {minutes}
                                                </Button>
                                            );
                                        })}
                                    </div>
                                    <InputError message={errors.avg_consultation_minutes} />
                                </div>
                            </div>
                        </Section>

                        <Section title={tr('Availability')}>
                            <div className="grid gap-3">
                                <SwitchField
                                    label={tr('Accepting online tokens today')}
                                    hint={tr('Turn off to stop new online tokens. Reception can still add walk-ins.')}
                                    checked={data.is_available_today}
                                    onChange={(value) => setData('is_available_today', value)}
                                />
                                <SwitchField
                                    label={tr('Active')}
                                    hint={tr('Inactive doctors are hidden from patients and the dashboard.')}
                                    checked={data.is_active}
                                    onChange={(value) => setData('is_active', value)}
                                />
                            </div>
                        </Section>
                    </div>

                    <PatientPreview {...data} />
                </div>

                <div className="bg-background sticky bottom-0 z-10 -mx-4 flex flex-wrap items-center gap-2 border-t px-4 py-4 sm:mx-0 sm:px-0">
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="size-4 animate-spin" />}
                        {tr('Save doctor')}
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href="/admin/doctors">{tr('Cancel')}</Link>
                    </Button>
                    {isDirty && <span className="text-muted-foreground ms-2 text-sm">{tr('Unsaved changes')}</span>}
                </div>
            </form>
        </AppLayout>
    );
}

function Section({ title, description, children }: { title: string; description?: string; children: ReactNode }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                {description && <CardDescription>{description}</CardDescription>}
            </CardHeader>
            <CardContent>{children}</CardContent>
        </Card>
    );
}

interface PreviewProps {
    name: string;
    specialty: string;
    token_prefix: string;
    avg_consultation_minutes: number;
    is_available_today: boolean;
    is_active: boolean;
}

/** The doctor's card on the patient page, redrawn as the form is filled in. */
function PatientPreview({ name, specialty, token_prefix, avg_consultation_minutes, is_available_today, is_active }: PreviewProps) {
    return (
        <aside className="lg:sticky lg:top-6" aria-label={tr('What patients see')}>
            <p className="text-muted-foreground mb-3 text-sm font-medium">{tr('What patients see')}</p>
            {is_active ? (
                <div className="bg-card rounded-2xl border p-5 shadow-xs">
                    <div className="flex items-center gap-3">
                        <span className="bg-accent text-accent-foreground flex size-11 shrink-0 items-center justify-center rounded-xl">
                            <Stethoscope className="size-5" />
                        </span>
                        <div className="min-w-0">
                            <p className="truncate font-bold">{name || tr('Doctor name')}</p>
                            <p className="text-muted-foreground truncate text-sm">{specialty || tr('General')}</p>
                        </div>
                    </div>
                    <div className="bg-primary text-primary-foreground mt-5 rounded-xl p-4 text-center">
                        <p className="text-sm">{tr('First token of the day')}</p>
                        <p className="font-display mt-1 text-3xl font-extrabold tabular-nums">{token_prefix || 'A'}001</p>
                    </div>
                    <p className="text-muted-foreground mt-3 text-center text-sm">
                        {tr('With 5 people ahead, the wait is about {0} min.', avg_consultation_minutes * 5)}
                    </p>
                    <p
                        className={cn(
                            'mt-4 rounded-lg py-2 text-center text-sm font-medium',
                            is_available_today ? 'bg-success-soft text-success' : 'bg-muted text-muted-foreground',
                        )}
                    >
                        {is_available_today ? tr('Taking tokens') : tr('Paused today')}
                    </p>
                </div>
            ) : (
                <div className="text-muted-foreground flex flex-col items-center gap-3 rounded-2xl border border-dashed p-8 text-center text-sm">
                    <EyeOff className="size-6" />
                    {tr('Hidden. Patients cannot see this doctor.')}
                </div>
            )}
        </aside>
    );
}

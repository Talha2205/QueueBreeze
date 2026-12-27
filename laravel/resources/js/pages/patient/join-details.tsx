import { ComingSoonBadge } from '@/components/coming-soon-badge';
import InputError from '@/components/input-error';
import { PhoneInput } from '@/components/phone-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/public-layout';
import { useLocale } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, LoaderCircle, MessageCircle, MessageSquareText, Stethoscope } from 'lucide-react';
import { FormEventHandler } from 'react';

type JoinForm = {
    doctor_id: number;
    name: string;
    phone: string;
    channel: 'SMS' | 'WHATSAPP';
    website: string;
};

interface Doctor {
    id: number;
    name: string;
    specialty: string | null;
    clinic_name: string;
    country: string;
}

export default function JoinDetails({ doctor }: { doctor: Doctor }) {
    const { smsAvailable } = usePage<SharedData>().props;
    const { t } = useLocale();
    const channels = [
        { value: 'WHATSAPP', label: 'WhatsApp', hint: t.details.whatsappHint, icon: MessageCircle },
        { value: 'SMS', label: 'SMS', hint: t.details.smsHint, icon: MessageSquareText },
    ] as const;
    const { data, setData, post, processing, errors } = useForm<JoinForm>({
        doctor_id: doctor.id,
        name: '',
        phone: '',
        channel: 'WHATSAPP',
        website: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post('/join');
    };

    return (
        <PublicLayout>
            <Head title={t.details.title} />
            <Link href="/join" className="text-muted-foreground hover:text-foreground mb-6 inline-flex items-center gap-1.5 text-sm font-medium">
                <ArrowLeft className="size-4 rtl:rotate-180" /> {t.details.back}
            </Link>

            <div className="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_24rem]">
                <section className="bg-card rounded-2xl border p-6 shadow-xs sm:p-10">
                    <h1 className="text-3xl font-bold tracking-tight">{t.details.title}</h1>
                    <p className="text-muted-foreground mt-2">{t.details.text}</p>

                    <form onSubmit={submit} className="mt-8 grid gap-6" noValidate>
                        <div className="grid gap-6 md:grid-cols-2">
                            <div className="grid content-start gap-2">
                                <Label htmlFor="name">{t.details.name}</Label>
                                <Input
                                    id="name"
                                    autoComplete="name"
                                    autoFocus
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    aria-invalid={!!errors.name}
                                />
                                <InputError message={errors.name && (t.details.errors.name ?? errors.name)} />
                            </div>
                            <div className="grid content-start gap-2">
                                <Label htmlFor="phone">{t.details.phone}</Label>
                                <PhoneInput
                                    id="phone"
                                    defaultCountry={doctor.country}
                                    onChange={(phone) => setData('phone', phone)}
                                    aria-invalid={!!errors.phone}
                                />
                                <InputError message={errors.phone && (t.details.errors.phone ?? errors.phone)} />
                            </div>
                        </div>

                        <fieldset className="grid gap-2">
                            <legend className="mb-2 text-sm font-medium">{t.details.channel}</legend>
                            <div className="grid gap-3 sm:grid-cols-2">
                                {channels.map(({ value, label, hint, icon: Icon }) => {
                                    const soon = value === 'SMS' && !smsAvailable;
                                    return (
                                        <label
                                            key={value}
                                            aria-disabled={soon || undefined}
                                            className={cn(
                                                'flex items-center gap-3 rounded-xl border-2 p-4 transition-colors',
                                                soon
                                                    ? 'bg-muted cursor-not-allowed border-transparent opacity-60'
                                                    : data.channel === value
                                                      ? 'border-primary bg-accent cursor-pointer'
                                                      : 'hover:border-input bg-muted cursor-pointer border-transparent',
                                            )}
                                        >
                                            <input
                                                type="radio"
                                                name="channel"
                                                value={value}
                                                checked={data.channel === value}
                                                disabled={soon}
                                                onChange={() => setData('channel', value)}
                                                className="sr-only"
                                            />
                                            <Icon
                                                className={cn('size-6 shrink-0', data.channel === value ? 'text-primary' : 'text-muted-foreground')}
                                            />
                                            <span className="min-w-0 flex-1">
                                                <span className="flex flex-wrap items-center gap-2 font-semibold">
                                                    {label}
                                                    {soon && <ComingSoonBadge label={t.comingSoon} />}
                                                </span>
                                                <span className="text-foreground/75 block text-sm">{hint}</span>
                                            </span>
                                        </label>
                                    );
                                })}
                            </div>
                            <InputError message={errors.channel} />
                        </fieldset>

                        {/* Honeypot: hidden from people, filled in by bots. */}
                        <input
                            type="text"
                            name="website"
                            tabIndex={-1}
                            autoComplete="off"
                            aria-hidden="true"
                            className="hidden"
                            value={data.website}
                            onChange={(e) => setData('website', e.target.value)}
                        />

                        <div>
                            <Button type="submit" size="lg" disabled={processing} className="w-full sm:w-auto">
                                {processing && <LoaderCircle className="size-4 animate-spin" />}
                                {t.details.submit}
                            </Button>
                        </div>
                    </form>
                </section>

                <aside className="bg-sidebar rounded-2xl p-8 text-white lg:sticky lg:top-24">
                    <p className="text-sm text-white/70">{t.details.with}</p>
                    <div className="mt-3 flex items-center gap-4">
                        <span className="bg-token text-token-foreground flex size-12 shrink-0 items-center justify-center rounded-xl">
                            <Stethoscope className="size-6" />
                        </span>
                        <div className="min-w-0">
                            <p className="font-display truncate text-xl font-bold">{doctor.name}</p>
                            <p className="truncate text-white/70">{doctor.specialty ?? t.join.general}</p>
                        </div>
                    </div>
                    <p className="mt-4 text-sm text-white/70">{doctor.clinic_name}</p>

                    <h2 className="mt-8 border-t border-white/10 pt-6 font-semibold">{t.details.next}</h2>
                    <ol className="mt-4 space-y-4">
                        {t.details.steps.map((text, index) => (
                            <li key={text} className="flex gap-3 text-sm text-white/80">
                                <span className="bg-token text-token-foreground flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold">
                                    {index + 1}
                                </span>
                                {text}
                            </li>
                        ))}
                    </ol>
                </aside>
            </div>
        </PublicLayout>
    );
}

import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/public-layout';
import { cn } from '@/lib/utils';
import { Head, Link, usePoll } from '@inertiajs/react';
import { MapPin, Stethoscope } from 'lucide-react';

interface ClinicOption {
    id: number;
    name: string;
    slug: string;
    address: string | null;
}

interface DoctorOption {
    id: number;
    name: string;
    specialty: string | null;
    accepting: boolean;
    now_serving: string | null;
    waiting: number;
    wait_text: string;
}

export default function Join({ clinics, clinic, doctors }: { clinics: ClinicOption[]; clinic: ClinicOption | null; doctors: DoctorOption[] }) {
    usePoll(15000, { only: ['doctors'] });

    return (
        <PublicLayout>
            <Head title="Choose a doctor" />
            <div className="flex flex-wrap items-end justify-between gap-6">
                <div>
                    <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">Choose a doctor</h1>
                    {clinic && (
                        <p className="text-muted-foreground mt-2 flex flex-wrap items-center gap-x-2 text-lg">
                            <span className="text-foreground font-semibold">{clinic.name}</span>
                            {clinic.address && (
                                <span className="flex items-center gap-1">
                                    <MapPin className="size-4" /> {clinic.address}
                                </span>
                            )}
                        </p>
                    )}
                </div>
                <p className="text-muted-foreground text-sm">Queues update on their own every few seconds.</p>
            </div>

            {clinics.length > 1 && (
                <nav className="bg-card mt-6 inline-flex flex-wrap gap-1 rounded-xl border p-1" aria-label="Clinics">
                    {clinics.map((c) => (
                        <Link
                            key={c.id}
                            href={`/join?clinic=${c.slug}`}
                            className={cn(
                                'rounded-lg px-4 py-2 text-sm font-semibold transition-colors',
                                c.id === clinic?.id
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                            )}
                        >
                            {c.name}
                        </Link>
                    ))}
                </nav>
            )}

            {clinic === null ? (
                <EmptyState text="No clinic is taking tokens right now. Please check back later." />
            ) : doctors.length === 0 ? (
                <EmptyState text="This clinic hasn't listed any doctors yet." />
            ) : (
                <ul className="mt-8 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    {doctors.map((doctor) => (
                        <li
                            key={doctor.id}
                            className={cn('bg-card flex flex-col rounded-2xl border p-6 shadow-xs', !doctor.accepting && 'opacity-70')}
                        >
                            <div className="flex items-start gap-4">
                                <span className="bg-accent text-accent-foreground flex size-12 shrink-0 items-center justify-center rounded-xl">
                                    <Stethoscope className="size-6" />
                                </span>
                                <div className="min-w-0">
                                    <h2 className="truncate text-lg font-bold">{doctor.name}</h2>
                                    <p className="text-muted-foreground">{doctor.specialty ?? 'General'}</p>
                                </div>
                            </div>

                            <div className="mt-6 grid grid-cols-2 gap-3">
                                <div className="bg-token-soft text-token-foreground dark:text-foreground rounded-xl p-4">
                                    <p className="text-sm font-medium opacity-80">Now serving</p>
                                    <p className="font-display mt-1 text-3xl font-extrabold tabular-nums">{doctor.now_serving ?? '—'}</p>
                                </div>
                                <div className="bg-muted rounded-xl p-4">
                                    <p className="text-muted-foreground text-sm font-medium">In line</p>
                                    <p className="font-display mt-1 text-3xl font-extrabold tabular-nums">{doctor.waiting}</p>
                                    <p className="text-muted-foreground truncate text-xs">
                                        {doctor.waiting > 0 ? `About ${doctor.wait_text}` : 'No wait'}
                                    </p>
                                </div>
                            </div>

                            <div className="mt-6 flex-1" />
                            {doctor.accepting ? (
                                <Button size="lg" className="w-full" asChild>
                                    <Link href={`/join/details?doctor=${doctor.id}`}>Get a token</Link>
                                </Button>
                            ) : (
                                <Button size="lg" className="w-full" variant="outline" disabled>
                                    Not taking tokens today
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </PublicLayout>
    );
}

function EmptyState({ text }: { text: string }) {
    return <div className="bg-card text-muted-foreground mt-8 rounded-2xl border border-dashed p-12 text-center">{text}</div>;
}

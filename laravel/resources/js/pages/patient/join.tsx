import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import PublicLayout from '@/layouts/public-layout';
import { cn } from '@/lib/utils';
import { Head, Link, usePoll } from '@inertiajs/react';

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
            <h1 className="text-2xl font-semibold tracking-tight">Choose a doctor</h1>

            {clinics.length > 1 && (
                <nav className="mt-4 flex flex-wrap gap-2" aria-label="Clinics">
                    {clinics.map((c) => (
                        <Button key={c.id} variant={c.id === clinic?.id ? 'default' : 'outline'} size="sm" asChild>
                            <Link href={`/join?clinic=${c.slug}`}>{c.name}</Link>
                        </Button>
                    ))}
                </nav>
            )}

            {clinic === null ? (
                <Card className="mt-6">
                    <CardContent className="text-muted-foreground py-8 text-center">No clinic is taking tokens right now.</CardContent>
                </Card>
            ) : (
                <>
                    <p className="text-muted-foreground mt-2">
                        <span className="text-foreground font-medium">{clinic.name}</span>
                        {clinic.address && ` · ${clinic.address}`}
                    </p>
                    {doctors.length === 0 ? (
                        <Card className="mt-6">
                            <CardContent className="text-muted-foreground py-8 text-center">No doctors are listed for this clinic yet.</CardContent>
                        </Card>
                    ) : (
                        <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {doctors.map((doctor) => (
                                <Card key={doctor.id} className={cn('gap-4', !doctor.accepting && 'opacity-60')}>
                                    <CardHeader className="flex-row items-start justify-between gap-2">
                                        <div className="min-w-0">
                                            <CardTitle className="truncate">{doctor.name}</CardTitle>
                                            <p className="text-muted-foreground mt-1 text-sm">{doctor.specialty ?? 'General'}</p>
                                        </div>
                                        {!doctor.accepting && <Badge variant="outline">Closed today</Badge>}
                                    </CardHeader>
                                    <CardContent className="grid grid-cols-2 gap-3 text-sm">
                                        <div>
                                            <p className="text-muted-foreground text-xs uppercase">Now serving</p>
                                            <p className="font-mono text-xl font-bold">{doctor.now_serving ?? '—'}</p>
                                        </div>
                                        <div>
                                            <p className="text-muted-foreground text-xs uppercase">In line</p>
                                            <p className="text-xl font-bold tabular-nums">{doctor.waiting}</p>
                                            <p className="text-muted-foreground text-xs">{doctor.waiting > 0 ? doctor.wait_text : 'No wait'}</p>
                                        </div>
                                    </CardContent>
                                    <CardFooter>
                                        {doctor.accepting ? (
                                            <Button className="w-full" asChild>
                                                <Link href={`/join/details?doctor=${doctor.id}`}>Get token</Link>
                                            </Button>
                                        ) : (
                                            <Button className="w-full" variant="outline" disabled>
                                                Not taking tokens today
                                            </Button>
                                        )}
                                    </CardFooter>
                                </Card>
                            ))}
                        </div>
                    )}
                </>
            )}
        </PublicLayout>
    );
}

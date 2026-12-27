import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { localizeWait } from '@/lib/locale';
import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { Link, router } from '@inertiajs/react';
import { ArrowRight, Pause, Play } from 'lucide-react';

export interface DoctorSummary {
    id: number;
    name: string;
    specialty: string | null;
    token_prefix: string;
    is_available_today: boolean;
    now_serving: string | null;
    waiting: number;
    wait_text: string;
}

export function DoctorCard({ doctor }: { doctor: DoctorSummary }) {
    const toggle = () => router.post(route('doctors.availability', doctor.id), {}, { preserveScroll: true });

    return (
        <Card className="flex flex-col gap-5 p-5">
            <div className="flex items-start justify-between gap-3">
                <div className="flex min-w-0 items-center gap-3">
                    <div className="bg-accent text-accent-foreground font-display flex size-10 shrink-0 items-center justify-center rounded-lg text-sm font-bold">
                        {doctor.token_prefix}
                    </div>
                    <div className="min-w-0">
                        <h3 className="truncate text-base leading-tight font-semibold">{doctor.name}</h3>
                        <p className="text-muted-foreground mt-0.5 truncate text-sm">{doctor.specialty ?? tr('General')}</p>
                    </div>
                </div>
                <span
                    className={cn(
                        'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium',
                        doctor.is_available_today ? 'bg-success-soft text-success' : 'bg-muted text-muted-foreground',
                    )}
                >
                    <span aria-hidden className={cn('size-1.5 rounded-full', doctor.is_available_today ? 'bg-success' : 'bg-muted-foreground/50')} />
                    {doctor.is_available_today ? tr('Taking tokens') : tr('Paused')}
                </span>
            </div>

            <div className="grid grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] gap-3">
                <div className={cn('rounded-lg p-3', doctor.now_serving ? 'bg-success-soft text-success' : 'bg-muted text-muted-foreground')}>
                    <p className="text-xs font-medium opacity-80">{tr('Now serving')}</p>
                    <p className="font-display mt-1 text-3xl leading-none font-extrabold tracking-tight tabular-nums">{doctor.now_serving ?? '—'}</p>
                </div>
                <div className="bg-muted/60 rounded-lg p-3">
                    <p className="text-muted-foreground text-xs font-medium">{tr('Waiting')}</p>
                    <p className="font-display mt-1 text-3xl leading-none font-bold tabular-nums">{doctor.waiting}</p>
                    <p className="text-muted-foreground mt-1.5 truncate text-xs">
                        {doctor.waiting > 0 ? localizeWait(doctor.wait_text) : tr('Queue is clear')}
                    </p>
                </div>
            </div>

            <div className="mt-auto flex flex-wrap gap-2">
                <Button asChild className="min-w-32 flex-1">
                    <Link href={`/doctors/${doctor.id}/queue`}>
                        {tr('Open queue')} <ArrowRight className="size-4 rtl:rotate-180" />
                    </Link>
                </Button>
                <Button variant="outline" onClick={toggle} title={doctor.is_available_today ? tr('Stop online tokens') : tr('Resume online tokens')}>
                    {doctor.is_available_today ? <Pause className="size-4" /> : <Play className="size-4" />}
                    {doctor.is_available_today ? tr('Pause') : tr('Resume')}
                </Button>
            </div>
        </Card>
    );
}

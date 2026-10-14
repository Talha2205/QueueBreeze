import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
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
        <Card className={cn('gap-4', !doctor.is_available_today && 'opacity-75')}>
            <CardHeader className="flex-row items-start justify-between gap-2">
                <div className="min-w-0">
                    <CardTitle className="truncate">{doctor.name}</CardTitle>
                    <p className="text-muted-foreground mt-1 truncate text-sm">{doctor.specialty ?? 'General'}</p>
                </div>
                <Badge
                    variant="outline"
                    className={
                        doctor.is_available_today
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300'
                            : 'text-muted-foreground'
                    }
                >
                    {doctor.is_available_today ? 'Taking tokens' : 'Paused'}
                </Badge>
            </CardHeader>
            <CardContent className="grid grid-cols-2 gap-3">
                <div className="bg-muted/60 rounded-lg p-3">
                    <p className="text-muted-foreground text-xs font-medium tracking-wide uppercase">Now serving</p>
                    <p className="mt-1 font-mono text-2xl font-bold">{doctor.now_serving ?? '—'}</p>
                </div>
                <div className="bg-muted/60 rounded-lg p-3">
                    <p className="text-muted-foreground text-xs font-medium tracking-wide uppercase">Waiting</p>
                    <p className="mt-1 text-2xl font-bold tabular-nums">{doctor.waiting}</p>
                    <p className="text-muted-foreground truncate text-xs">{doctor.waiting > 0 ? doctor.wait_text : 'Queue is clear'}</p>
                </div>
            </CardContent>
            <CardFooter className="gap-2">
                <Button asChild className="flex-1">
                    <Link href={`/doctors/${doctor.id}/queue`}>
                        Open queue <ArrowRight className="size-4" />
                    </Link>
                </Button>
                <Button variant="outline" onClick={toggle} title={doctor.is_available_today ? 'Stop online tokens' : 'Resume online tokens'}>
                    {doctor.is_available_today ? <Pause className="size-4" /> : <Play className="size-4" />}
                    {doctor.is_available_today ? 'Pause' : 'Resume'}
                </Button>
            </CardFooter>
        </Card>
    );
}

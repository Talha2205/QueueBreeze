import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { ArrowUpRight, type LucideIcon } from 'lucide-react';

interface StatCardProps {
    label: string;
    value: number;
    icon: LucideIcon;
    tone?: 'default' | 'success' | 'danger' | 'info';
    href?: string;
}

const TONES = {
    default: 'bg-secondary text-secondary-foreground',
    info: 'bg-accent text-accent-foreground',
    success: 'bg-success-soft text-success',
    danger: 'bg-destructive/10 text-destructive',
};

export function StatCard({ label, value, icon: Icon, tone = 'default', href }: StatCardProps) {
    const body = (
        <Card
            className={cn(
                'group flex h-full items-start justify-between gap-2 p-4 transition-colors sm:gap-3 sm:p-5',
                href && 'hover:border-primary/40',
            )}
        >
            <div className="min-w-0">
                <p className="text-muted-foreground flex items-center gap-1 text-sm leading-tight font-medium">
                    {label}
                    {href && <ArrowUpRight className="size-3.5 opacity-0 transition-opacity group-hover:opacity-100" />}
                </p>
                <p
                    className={cn(
                        'font-display mt-2 text-3xl leading-none font-bold tabular-nums',
                        tone === 'danger' && value > 0 && 'text-destructive',
                    )}
                >
                    {value}
                </p>
            </div>
            <div className={cn('flex size-9 shrink-0 items-center justify-center rounded-lg sm:size-10', TONES[tone])}>
                <Icon className="size-5" />
            </div>
        </Card>
    );

    return href ? (
        <Link href={href} className="focus-visible:ring-ring block rounded-xl focus-visible:ring-2 focus-visible:outline-none">
            {body}
        </Link>
    ) : (
        body
    );
}

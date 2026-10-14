import { Card, CardContent } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { type LucideIcon } from 'lucide-react';

interface StatCardProps {
    label: string;
    value: number;
    icon: LucideIcon;
    tone?: 'default' | 'success' | 'danger' | 'info';
    href?: string;
}

const TONES = {
    default: 'bg-muted text-foreground',
    info: 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
    success: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    danger: 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300',
};

export function StatCard({ label, value, icon: Icon, tone = 'default', href }: StatCardProps) {
    const body = (
        <Card className={cn('gap-0 py-0 transition-colors', href && 'hover:border-foreground/20')}>
            <CardContent className="flex items-center gap-4 p-4">
                <div className={cn('flex size-10 shrink-0 items-center justify-center rounded-lg', TONES[tone])}>
                    <Icon className="size-5" />
                </div>
                <div className="min-w-0">
                    <p className="text-muted-foreground truncate text-sm">{label}</p>
                    <p className="text-2xl font-semibold tabular-nums">{value}</p>
                </div>
            </CardContent>
        </Card>
    );

    return href ? <Link href={href}>{body}</Link> : body;
}

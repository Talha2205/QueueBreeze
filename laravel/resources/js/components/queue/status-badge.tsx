import { Badge } from '@/components/ui/badge';
import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { type QueueStatus } from '@/types';

const STYLES: Record<QueueStatus, string> = {
    WAITING: 'border-transparent bg-secondary text-secondary-foreground',
    CALLED: 'border-next/40 bg-next-soft text-next-foreground',
    IN_PROGRESS: 'border-success/30 bg-success-soft text-success',
    COMPLETED: 'border-primary/25 bg-accent text-accent-foreground',
    SKIPPED: 'border-hold/40 bg-hold-soft text-hold-foreground',
    CANCELLED: 'border-border text-muted-foreground bg-transparent',
};

export const QUEUE_STATUS_LABELS: Record<QueueStatus, string> = {
    WAITING: 'Waiting',
    CALLED: 'Called',
    IN_PROGRESS: 'In progress',
    COMPLETED: 'Completed',
    SKIPPED: 'Skipped',
    CANCELLED: 'Cancelled',
};

const DOTS: Record<QueueStatus, string> = {
    WAITING: 'bg-muted-foreground/60',
    CALLED: 'bg-next',
    IN_PROGRESS: 'bg-success',
    COMPLETED: 'bg-primary',
    SKIPPED: 'bg-hold',
    CANCELLED: 'bg-muted-foreground/40',
};

export function QueueStatusBadge({ status, label, className }: { status: QueueStatus; label?: string; className?: string }) {
    return (
        <Badge variant="outline" className={cn('gap-1.5 font-medium', STYLES[status], className)}>
            <span aria-hidden className={cn('size-1.5 rounded-full', DOTS[status], status === 'CALLED' && 'animate-pulse')} />
            {label ?? tr(QUEUE_STATUS_LABELS[status])}
        </Badge>
    );
}

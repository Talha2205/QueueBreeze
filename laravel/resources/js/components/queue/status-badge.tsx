import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { type QueueStatus } from '@/types';

const STYLES: Record<QueueStatus, string> = {
    WAITING: 'border-transparent bg-secondary text-secondary-foreground',
    CALLED: 'border-token/60 bg-token-soft text-token-foreground dark:text-token',
    IN_PROGRESS: 'border-primary/25 bg-accent text-accent-foreground',
    COMPLETED: 'border-success/30 bg-success-soft text-success',
    SKIPPED: 'border-destructive/40 bg-transparent text-destructive',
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
    CALLED: 'bg-token',
    IN_PROGRESS: 'bg-primary',
    COMPLETED: 'bg-success',
    SKIPPED: 'bg-destructive',
    CANCELLED: 'bg-muted-foreground/40',
};

export function QueueStatusBadge({ status, className }: { status: QueueStatus; className?: string }) {
    return (
        <Badge variant="outline" className={cn('gap-1.5 font-medium', STYLES[status], className)}>
            <span aria-hidden className={cn('size-1.5 rounded-full', DOTS[status], status === 'CALLED' && 'animate-pulse')} />
            {QUEUE_STATUS_LABELS[status]}
        </Badge>
    );
}

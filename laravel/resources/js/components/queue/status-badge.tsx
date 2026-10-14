import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { type QueueStatus } from '@/types';

const STYLES: Record<QueueStatus, string> = {
    WAITING: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-300',
    CALLED: 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300',
    IN_PROGRESS: 'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950 dark:text-violet-300',
    COMPLETED: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
    SKIPPED: 'border-orange-200 bg-orange-50 text-orange-700 dark:border-orange-900 dark:bg-orange-950 dark:text-orange-300',
    CANCELLED: 'text-muted-foreground',
};

export const QUEUE_STATUS_LABELS: Record<QueueStatus, string> = {
    WAITING: 'Waiting',
    CALLED: 'Called',
    IN_PROGRESS: 'In progress',
    COMPLETED: 'Completed',
    SKIPPED: 'Skipped',
    CANCELLED: 'Cancelled',
};

export function QueueStatusBadge({ status, className }: { status: QueueStatus; className?: string }) {
    return (
        <Badge variant="outline" className={cn(STYLES[status], className)}>
            {QUEUE_STATUS_LABELS[status]}
        </Badge>
    );
}

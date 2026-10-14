import { Badge } from '@/components/ui/badge';
import { type NotificationStatus } from '@/types';

const STYLES: Record<NotificationStatus, string> = {
    QUEUED: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300',
    SENT: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
    FAILED: 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300',
};

const LABELS: Record<NotificationStatus, string> = { QUEUED: 'Queued', SENT: 'Sent', FAILED: 'Failed' };

export function NotificationStatusBadge({ status, title }: { status: NotificationStatus; title?: string | null }) {
    return (
        <Badge variant="outline" className={STYLES[status]} title={title ?? undefined}>
            {LABELS[status]}
        </Badge>
    );
}

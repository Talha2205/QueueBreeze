import { Badge } from '@/components/ui/badge';
import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { type NotificationStatus } from '@/types';

const STYLES: Record<NotificationStatus, string> = {
    QUEUED: 'border-next/40 bg-next-soft text-next-foreground',
    SENT: 'border-success/30 bg-success-soft text-success',
    FAILED: 'border-destructive/30 bg-destructive/10 text-destructive',
    PENDING_MANUAL: 'border-next/40 bg-next-soft text-next-foreground',
    SENT_MANUAL: 'border-success/30 bg-success-soft text-success',
    DISMISSED: 'border-border bg-muted text-muted-foreground',
};

export const NOTIFICATION_STATUS_LABELS: Record<NotificationStatus, string> = {
    QUEUED: 'Queued',
    SENT: 'Sent',
    FAILED: 'Failed',
    PENDING_MANUAL: 'To send',
    SENT_MANUAL: 'Sent by staff',
    DISMISSED: 'Dismissed',
};

interface NotificationStatusBadgeProps {
    status: NotificationStatus;
    title?: string | null;
    /** The clinic was in log mode: the message was recorded but never reached the phone. */
    loggedOnly?: boolean;
}

export function NotificationStatusBadge({ status, title, loggedOnly = false }: NotificationStatusBadgeProps) {
    if (status === 'SENT' && loggedOnly) {
        return (
            <Badge
                variant="outline"
                className="border-border bg-muted text-muted-foreground border-dashed font-medium"
                title={tr('Log driver: recorded, not sent to the phone')}
            >
                {tr('Logged only')}
            </Badge>
        );
    }

    return (
        <Badge variant="outline" className={cn('gap-1.5', STYLES[status])} title={title ?? undefined}>
            <span aria-hidden className="size-1.5 rounded-full bg-current" />
            {tr(NOTIFICATION_STATUS_LABELS[status])}
        </Badge>
    );
}

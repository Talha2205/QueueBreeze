import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { type SmsGatewayStatus } from '@/types';

const STATES: Record<SmsGatewayStatus, { label: string; className: string; dot: string; title: string }> = {
    online: {
        label: 'online',
        className: 'bg-success-soft text-success',
        dot: 'bg-success',
        title: 'The Android gateway phone answered in the last minute.',
    },
    offline: {
        label: 'offline',
        className: 'bg-destructive/10 text-destructive',
        dot: 'bg-destructive',
        title: 'The Android gateway phone did not answer. Check it is on, charging and on the same network.',
    },
    log: {
        label: 'coming soon',
        className: 'bg-muted text-muted-foreground',
        dot: 'bg-muted-foreground/50',
        title: 'SMS is not set up yet. Patients get their updates on WhatsApp.',
    },
};

export function SmsGatewayBadge({ status, compact = false }: { status: SmsGatewayStatus; compact?: boolean }) {
    const state = STATES[status];

    return (
        <span className={cn('inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-medium', state.className)} title={tr(state.title)}>
            <span aria-hidden className={cn('size-2 rounded-full', state.dot)} />
            {compact ? tr(state.label) : status === 'log' ? tr('SMS: {0}', tr(state.label)) : tr('SMS gateway: {0}', tr(state.label))}
        </span>
    );
}

import { Badge } from '@/components/ui/badge';
import { type NotificationChannel } from '@/types';
import { BellRing, MessageCircle, MessageSquareText } from 'lucide-react';

const CHANNELS: Record<NotificationChannel, { label: string; icon: typeof BellRing; className: string }> = {
    SMS: { label: 'SMS', icon: MessageSquareText, className: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-300' },
    WHATSAPP: {
        label: 'WhatsApp',
        icon: MessageCircle,
        className: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
    },
    PUSH: { label: 'Push', icon: BellRing, className: 'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950 dark:text-violet-300' },
};

export const channelLabel = (channel: NotificationChannel) => CHANNELS[channel].label;

export function ChannelBadge({ channel }: { channel: NotificationChannel }) {
    const { label, icon: Icon, className } = CHANNELS[channel];

    return (
        <Badge variant="outline" className={`gap-1 ${className}`}>
            <Icon className="size-3" />
            {label}
        </Badge>
    );
}

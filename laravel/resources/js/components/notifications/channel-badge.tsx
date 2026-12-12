import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { type NotificationChannel } from '@/types';
import { BellRing, MessageCircle, MessageSquareText } from 'lucide-react';

const CHANNELS: Record<NotificationChannel, { label: string; icon: typeof BellRing; className: string }> = {
    SMS: { label: 'SMS', icon: MessageSquareText, className: 'border-primary/20 bg-accent text-accent-foreground' },
    WHATSAPP: { label: 'WhatsApp', icon: MessageCircle, className: 'border-success/30 bg-success-soft text-success' },
    PUSH: { label: 'Push', icon: BellRing, className: 'border-token/40 bg-token-soft text-token-foreground dark:text-token' },
};

export const channelLabel = (channel: NotificationChannel) => CHANNELS[channel].label;

export const channelIcon = (channel: NotificationChannel) => CHANNELS[channel].icon;

export function ChannelBadge({ channel }: { channel: NotificationChannel }) {
    const { label, icon: Icon, className } = CHANNELS[channel];

    return (
        <Badge variant="outline" className={cn('gap-1 font-medium', className)}>
            <Icon className="size-3" />
            {label}
        </Badge>
    );
}

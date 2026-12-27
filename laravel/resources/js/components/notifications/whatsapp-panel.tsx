import { WhatsAppButton } from '@/components/notifications/whatsapp-button';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useWhatsAppOutbox } from '@/hooks/use-whatsapp-outbox';
import { dateLocale, ltr, tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { type WhatsAppQueueRow } from '@/types';
import { CheckCircle2, MessageCircle, X } from 'lucide-react';

const URGENT: Partial<Record<WhatsAppQueueRow['type'], string>> = {
    APPROACHING: 'border-s-next bg-next-soft/50',
    CALLED: 'border-s-primary bg-accent/60',
};

const formatTime = (iso: string) => new Intl.DateTimeFormat(dateLocale(), { hour: '2-digit', minute: '2-digit' }).format(new Date(iso));

/** WhatsApp messages waiting for the receptionist to send from the clinic's own WhatsApp. */
export function WhatsAppPanel({ rows }: { rows: WhatsAppQueueRow[] }) {
    const { visible, close } = useWhatsAppOutbox(rows);

    return (
        <section className="@container space-y-4">
            <div className="flex items-baseline justify-between gap-3">
                <h2 className="flex items-center gap-2 text-lg font-semibold">
                    {tr('WhatsApp to send')}
                    {visible.length > 0 && <Badge className="bg-success text-success-foreground tabular-nums">{visible.length}</Badge>}
                </h2>
                <p className={cn('text-muted-foreground text-sm', visible.length > 0 && 'hidden @md:block')}>
                    {visible.length === 0
                        ? tr('All caught up')
                        : tr('{0} WhatsApp {1} to send', visible.length, visible.length === 1 ? 'message' : 'messages')}
                </p>
            </div>
            <Card className="overflow-hidden">
                {visible.length === 0 ? (
                    <div className="flex flex-col items-center gap-2 px-6 py-10 text-center">
                        <CheckCircle2 className="text-success size-5" />
                        <p className="text-muted-foreground text-sm">
                            {tr('No WhatsApp messages waiting. New ones appear here as the queue moves.')}
                        </p>
                    </div>
                ) : (
                    <ul className="max-h-[22rem] divide-y overflow-y-auto overscroll-contain xl:max-h-[min(22rem,40svh)]">
                        {visible.map((row) => (
                            <li
                                key={row.id}
                                className={cn(
                                    'flex flex-col gap-3 border-s-4 border-s-transparent px-4 py-3 @md:flex-row @md:items-center',
                                    URGENT[row.type],
                                )}
                            >
                                <div className="min-w-0 flex-1 space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        {row.token_number && <span className="font-display text-lg font-bold tabular-nums">{row.token_number}</span>}
                                        <span className="text-sm font-semibold">{tr(row.type_label)}</span>
                                        <span className="text-muted-foreground text-xs tabular-nums">· {formatTime(row.created_at)}</span>
                                    </div>
                                    <p className="text-muted-foreground truncate text-xs">
                                        {row.patient_name ? `${row.patient_name} · ` : ''}
                                        <span className="tabular-nums">{ltr(row.recipient)}</span>
                                    </p>
                                    <p className="line-clamp-2 text-sm" title={row.body}>
                                        {row.body}
                                    </p>
                                </div>
                                <div className="flex shrink-0 gap-2">
                                    <WhatsAppButton href={row.url} onOpen={() => close(row, 'mark-sent')} className="flex-1 @md:flex-none" />
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        title={tr('Dismiss without sending')}
                                        aria-label={tr('Dismiss')}
                                        onClick={() => close(row, 'dismiss')}
                                    >
                                        <X className="size-4" />
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </Card>
            <p className="text-muted-foreground flex gap-1.5 text-xs">
                <MessageCircle className="mt-0.5 size-3.5 shrink-0" />
                {tr('Messages go from the WhatsApp account logged in on this computer.')}
            </p>
        </section>
    );
}

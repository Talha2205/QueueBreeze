import { WhatsAppButton } from '@/components/notifications/whatsapp-button';
import { Button } from '@/components/ui/button';
import { useWhatsAppOutbox } from '@/hooks/use-whatsapp-outbox';
import { ltr, tr } from '@/lib/tr';
import { type WhatsAppQueueRow } from '@/types';
import { X } from 'lucide-react';

/**
 * The next WhatsApp message to send, floating in the corner so it appears right after "Call"
 * without moving the queue table under the pointer. Sending or dismissing brings up the next one.
 */
export function WhatsAppDock({ rows }: { rows: WhatsAppQueueRow[] }) {
    const { visible, close } = useWhatsAppOutbox(rows);
    const row = visible[0];

    return (
        <div aria-live="polite" className="fixed end-4 bottom-4 z-40 w-[22rem] max-w-[calc(100vw-2rem)] print:hidden">
            {row && (
                <section aria-label={tr('WhatsApp to send')} className="bg-card border-token rounded-xl border-2 p-4 shadow-xl">
                    <div className="flex items-start justify-between gap-2">
                        <div className="min-w-0">
                            <p className="text-sm font-semibold">
                                <span className="font-display me-2 text-lg font-bold tabular-nums">{row.token_number}</span>
                                {tr(row.type_label)}
                            </p>
                            <p className="text-muted-foreground truncate text-xs">
                                {row.patient_name ? `${row.patient_name} · ` : ''}
                                <span className="tabular-nums">{ltr(row.recipient)}</span>
                            </p>
                        </div>
                        <Button
                            variant="ghost"
                            size="icon"
                            className="-me-1 -mt-1 size-8"
                            title={tr('Dismiss without sending')}
                            aria-label={tr('Dismiss without sending')}
                            onClick={() => close(row, 'dismiss')}
                        >
                            <X className="size-4" />
                        </Button>
                    </div>
                    <p className="my-3 line-clamp-2 text-sm" title={row.body}>
                        {row.body}
                    </p>
                    {/* Keyed, so the browser opens each patient's own link. */}
                    <WhatsAppButton key={row.id} href={row.url} onOpen={() => close(row, 'mark-sent')} className="w-full" />
                    {visible.length > 1 && (
                        <p className="text-muted-foreground mt-2 text-center text-xs">{tr('{0} more after this', visible.length - 1)}</p>
                    )}
                </section>
            )}
        </div>
    );
}

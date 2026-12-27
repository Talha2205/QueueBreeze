import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { tr } from '@/lib/tr';
import { WHATSAPP_TARGET } from '@/lib/whatsapp';
import { xsrfToken } from '@/lib/xsrf';
import { type NotificationType } from '@/types';
import { LoaderCircle, MessageCircle } from 'lucide-react';
import { useState } from 'react';

interface Message {
    type: NotificationType;
    label: string;
    url: string;
}

const jsonHeaders = () => ({ Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() });

/** Lets the receptionist send any of the clinic's WhatsApp templates to one patient, any time. */
export function WhatsAppMenu({ entryId, token }: { entryId: number; token: string }) {
    const [messages, setMessages] = useState<Message[] | null>(null);
    const [error, setError] = useState<string | null>(null);

    // Links are built when the menu opens, so positions and wait times are current.
    const load = async (open: boolean) => {
        if (!open) return;
        setMessages(null);
        setError(null);
        try {
            const response = await fetch(`/entries/${entryId}/whatsapp`, { headers: jsonHeaders() });
            if (!response.ok) throw new Error();
            setMessages((await response.json()).messages);
        } catch {
            setError(tr('Could not load messages.'));
        }
    };

    const record = (type: NotificationType) => {
        fetch(`/entries/${entryId}/whatsapp`, { method: 'POST', headers: jsonHeaders(), body: JSON.stringify({ type }) }).catch(() => undefined);
    };

    return (
        <DropdownMenu onOpenChange={load}>
            <DropdownMenuTrigger asChild>
                <Button
                    size="sm"
                    variant="ghost"
                    className="text-success hover:text-success"
                    title={tr('WhatsApp {0}', token)}
                    aria-label={tr('WhatsApp {0}', token)}
                >
                    <MessageCircle className="size-4" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-56">
                <DropdownMenuLabel>{tr('WhatsApp {0}', token)}</DropdownMenuLabel>
                <DropdownMenuSeparator />
                {error && <p className="text-destructive px-2 py-1.5 text-sm">{error}</p>}
                {!error && messages === null && (
                    <p className="text-muted-foreground flex items-center gap-2 px-2 py-1.5 text-sm">
                        <LoaderCircle className="size-3.5 animate-spin" /> {tr('Preparing…')}
                    </p>
                )}
                {messages?.length === 0 && (
                    <p className="text-muted-foreground px-2 py-1.5 text-sm">{tr('All WhatsApp templates are switched off.')}</p>
                )}
                {messages?.map((message) => (
                    <DropdownMenuItem key={message.type} asChild>
                        <a href={message.url} target={WHATSAPP_TARGET} onClick={() => record(message.type)}>
                            {tr(message.label)}
                        </a>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

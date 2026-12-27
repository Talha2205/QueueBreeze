import { Button } from '@/components/ui/button';
import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { WHATSAPP_TARGET } from '@/lib/whatsapp';
import { MessageCircle } from 'lucide-react';
import { type ReactNode } from 'react';

interface WhatsAppButtonProps {
    /** web.whatsapp.com or whatsapp:// link with the message already filled in. */
    href: string;
    /** Called as WhatsApp opens, to record that staff sent the message. */
    onOpen?: () => void;
    size?: 'sm' | 'default' | 'lg' | 'icon';
    className?: string;
    disabled?: boolean;
    children?: ReactNode;
}

/**
 * Opens WhatsApp (web or desktop app) with the message typed in, from the clinic's own account.
 * It is a real link, so the browser never treats the tab as a pop-up. The tab is named, so it is reused
 * on the next send instead of opening another one (no rel=noopener: that would force a new tab each time).
 */
export function WhatsAppButton({
    href,
    onOpen,
    size = 'default',
    className,
    disabled = false,
    children = tr('Send on WhatsApp'),
}: WhatsAppButtonProps) {
    return (
        <Button
            asChild
            size={size}
            className={cn('bg-success hover:bg-success/90 text-success-foreground', disabled && 'pointer-events-none opacity-50', className)}
        >
            <a href={href} target={WHATSAPP_TARGET} onClick={onOpen} aria-disabled={disabled}>
                <MessageCircle className="size-4" />
                {children}
            </a>
        </Button>
    );
}

import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { MessageCircle } from 'lucide-react';
import { type ReactNode } from 'react';

interface WhatsAppButtonProps {
    /** wa.me or whatsapp:// link with the message already filled in. */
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
 * It is a real link, so the browser never treats the new tab as a pop-up.
 */
export function WhatsAppButton({ href, onOpen, size = 'default', className, disabled = false, children = 'Send on WhatsApp' }: WhatsAppButtonProps) {
    return (
        <Button
            asChild
            size={size}
            className={cn('bg-success hover:bg-success/90 text-white', disabled && 'pointer-events-none opacity-50', className)}
        >
            <a href={href} target="_blank" rel="noopener noreferrer" onClick={onOpen} aria-disabled={disabled}>
                <MessageCircle className="size-4" />
                {children}
            </a>
        </Button>
    );
}

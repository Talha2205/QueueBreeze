import { cn } from '@/lib/utils';
import { type ReactNode } from 'react';

interface TokenTicketProps {
    number: string;
    label?: string;
    caption?: ReactNode;
    size?: 'sm' | 'md' | 'lg';
    className?: string;
}

const NUMBER_SIZES = { sm: 'text-4xl', md: 'text-6xl', lg: 'text-7xl sm:text-8xl' };

/** The saffron token slip: QueueBreeze's signature element, used wherever a token number is the point. */
export function TokenTicket({ number, label = 'Your token', caption, size = 'md', className }: TokenTicketProps) {
    return (
        <div className={cn('ticket-notch bg-token text-token-foreground relative rounded-2xl px-8 py-6 text-center', className)}>
            <p className="text-sm font-medium opacity-80">{label}</p>
            <p
                className={cn(
                    'font-display leading-none font-extrabold tracking-tight tabular-nums',
                    NUMBER_SIZES[size],
                    size === 'sm' ? 'mt-1' : 'mt-2',
                )}
            >
                {number}
            </p>
            {caption && (
                <>
                    <div className="border-token-foreground/25 mx-auto my-4 w-full border-t-2 border-dashed" />
                    <div className="text-sm font-medium">{caption}</div>
                </>
            )}
        </div>
    );
}

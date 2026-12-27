import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';

/** Marks a feature that is shown but not working yet (e.g. SMS before a gateway is set up). */
export function ComingSoonBadge({ className, label = tr('Coming soon') }: { className?: string; label?: string }) {
    return (
        <span
            className={cn(
                'bg-token/15 text-foreground inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-[0.7rem] font-semibold tracking-wide whitespace-nowrap uppercase',
                className,
            )}
        >
            {label}
        </span>
    );
}

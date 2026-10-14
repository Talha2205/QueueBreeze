import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

/** The saffron logo tile plus the wordmark. */
export function BrandMark({ className, inverted = false }: { className?: string; inverted?: boolean }) {
    return (
        <span
            className={cn(
                'font-display flex items-center gap-2.5 text-lg font-bold tracking-tight',
                inverted ? 'text-white' : 'text-foreground',
                className,
            )}
        >
            <span className="bg-token text-token-foreground flex size-9 items-center justify-center rounded-lg">
                <AppLogoIcon className="size-6 fill-current" />
            </span>
            QueueBreeze
        </span>
    );
}

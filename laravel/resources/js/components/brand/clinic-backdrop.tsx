import { cn } from '@/lib/utils';

/** A crowded clinic waiting room, faded behind the sign-in pages and the home page. Decorative only. */
export function ClinicBackdrop({ className }: { className?: string }) {
    return (
        <img
            src="/images/busy-clinic.svg"
            alt=""
            aria-hidden
            className={cn('pointer-events-none absolute inset-0 size-full object-cover object-bottom select-none', className)}
        />
    );
}

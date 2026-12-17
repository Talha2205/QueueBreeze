import { cn } from '@/lib/utils';
import { type ReactNode, useEffect, useRef, useState } from 'react';

interface Props {
    children: ReactNode;
    className?: string;
    /** Milliseconds to wait, so items in a group arrive one after another. */
    delay?: number;
}

/** Fades and slides its content in the first time it is scrolled into view. Always visible when the visitor prefers reduced motion. */
export function Reveal({ children, className, delay = 0 }: Props) {
    const ref = useRef<HTMLDivElement>(null);
    const [shown, setShown] = useState(false);

    useEffect(() => {
        if (!ref.current) return;
        const observer = new IntersectionObserver(
            ([entry]) => {
                if (!entry.isIntersecting) return;
                setShown(true);
                observer.disconnect();
            },
            // Start a little above the bottom edge, so the movement is actually seen.
            { rootMargin: '0px 0px -10% 0px' },
        );
        observer.observe(ref.current);
        return () => observer.disconnect();
    }, []);

    return (
        <div
            ref={ref}
            style={{ transitionDelay: `${delay}ms` }}
            className={cn(
                'transition-[opacity,translate] duration-700 ease-out motion-reduce:transition-none',
                !shown && 'motion-safe:translate-y-10 motion-safe:opacity-0',
                className,
            )}
        >
            {children}
        </div>
    );
}

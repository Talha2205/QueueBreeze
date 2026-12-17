import { cn } from '@/lib/utils';
import { type ReactNode, useEffect, useRef, useState } from 'react';

interface Props {
    children: ReactNode;
    className?: string;
    /** Milliseconds to wait, so items in a group arrive one after another. */
    delay?: number;
}

/**
 * Fades and slides its content in when it is scrolled into view, and back out when the visitor scrolls up past it.
 * Children can follow along with `group-data-[shown=true]/reveal:`. Always visible when the visitor prefers reduced motion.
 */
export function Reveal({ children, className, delay = 0 }: Props) {
    const ref = useRef<HTMLDivElement>(null);
    const [shown, setShown] = useState(false);

    useEffect(() => {
        if (!ref.current) return;
        const observer = new IntersectionObserver(
            // Content that left over the top edge stays, so only scrolling back up reverses it.
            ([entry]) => setShown(entry.isIntersecting || entry.boundingClientRect.top < 0),
            // Start a little above the bottom edge, so the movement is actually seen.
            { rootMargin: '0px 0px -15% 0px' },
        );
        observer.observe(ref.current);
        return () => observer.disconnect();
    }, []);

    return (
        <div
            ref={ref}
            data-shown={shown}
            style={{ transitionDelay: shown ? `${delay}ms` : '0ms' }}
            className={cn(
                'group/reveal transition-[opacity,translate] duration-700 ease-out motion-reduce:transition-none',
                !shown && 'motion-safe:translate-y-10 motion-safe:opacity-0',
                className,
            )}
        >
            {children}
        </div>
    );
}

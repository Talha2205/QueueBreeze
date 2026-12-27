import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { type PaginationLink } from '@/types';
import { Link } from '@inertiajs/react';

export function Pagination({ links }: { links: PaginationLink[] }) {
    if (links.length <= 3) return null;

    return (
        <nav className="flex flex-wrap items-center gap-1" aria-label={tr('Pagination')}>
            {links.map((link, index) => {
                const label = link.label.includes('&laquo;') ? tr('‹ Previous') : link.label.includes('&raquo;') ? tr('Next ›') : link.label;
                const className = cn(
                    'inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2 text-sm',
                    link.active ? 'bg-primary text-primary-foreground border-primary' : 'hover:bg-accent',
                    !link.url && 'pointer-events-none opacity-40',
                );

                return link.url ? (
                    <Link key={index} href={link.url} preserveScroll preserveState className={className}>
                        {label}
                    </Link>
                ) : (
                    <span key={index} className={className}>
                        {label}
                    </span>
                );
            })}
        </nav>
    );
}

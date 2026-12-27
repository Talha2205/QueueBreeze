import AppearanceToggleDropdown from '@/components/appearance-dropdown';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { LanguageToggle } from '@/components/language-toggle';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { tr } from '@/lib/tr';
import { type BreadcrumbItem as BreadcrumbItemType, type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';

export function AppSidebarHeader({ breadcrumbs = [] }: { breadcrumbs?: BreadcrumbItemType[] }) {
    const { auth } = usePage<SharedData>().props;

    return (
        <header className="bg-card/90 sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-3 border-b px-4 backdrop-blur sm:px-6">
            <div className="flex min-w-0 items-center gap-3">
                <SidebarTrigger className="-ms-1" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            <div className="flex items-center gap-2">
                <LanguageToggle />
                <AppearanceToggleDropdown />
                {auth.clinic && (
                    <Button variant="outline" size="sm" asChild>
                        <a href={`/join?clinic=${auth.clinic.slug}`} target="_blank" rel="noreferrer">
                            <ExternalLink className="size-4" /> <span className="hidden sm:inline">{tr('Patient page')}</span>
                        </a>
                    </Button>
                )}
            </div>
        </header>
    );
}

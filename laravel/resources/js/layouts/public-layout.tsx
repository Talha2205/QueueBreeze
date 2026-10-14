import AppLogoIcon from '@/components/app-logo-icon';
import { FlashToaster } from '@/components/flash-toaster';
import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { type ReactNode } from 'react';

/** Minimal shell for patient-facing pages: logo, staff link, centred content. */
export default function PublicLayout({ children }: { children: ReactNode }) {
    const { auth } = usePage<SharedData>().props;

    return (
        <div className="bg-background flex min-h-svh flex-col">
            <header className="border-b">
                <div className="mx-auto flex h-14 w-full max-w-5xl items-center justify-between px-4">
                    <Link href="/" className="flex items-center gap-2 font-semibold">
                        <span className="bg-primary text-primary-foreground flex size-8 items-center justify-center rounded-md">
                            <AppLogoIcon className="size-5 fill-current" />
                        </span>
                        QueueBreeze
                    </Link>
                    <Button variant="ghost" size="sm" asChild>
                        {auth.user ? <Link href="/dashboard">Dashboard</Link> : <Link href="/login">Staff login</Link>}
                    </Button>
                </div>
            </header>
            <main className="mx-auto w-full max-w-5xl flex-1 px-4 py-8">{children}</main>
            <footer className="text-muted-foreground border-t py-6 text-center text-xs">QueueBreeze · clinic queues without the waiting room</footer>
            <FlashToaster />
        </div>
    );
}

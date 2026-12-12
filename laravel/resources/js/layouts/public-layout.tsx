import AppearanceToggleDropdown from '@/components/appearance-dropdown';
import { BrandMark } from '@/components/brand-mark';
import { FlashToaster } from '@/components/flash-toaster';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { type ReactNode } from 'react';

/** Shell for patient-facing and marketing pages: wide header with sign-in, content, footer. */
export default function PublicLayout({ children, bare = false }: { children: ReactNode; bare?: boolean }) {
    const { auth } = usePage<SharedData>().props;

    return (
        <div className="bg-background flex min-h-svh flex-col">
            <header className="bg-card/85 sticky top-0 z-30 border-b backdrop-blur">
                <div className="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-2 px-3 sm:gap-4 sm:px-6 lg:px-8">
                    <Link href="/" aria-label="QueueCinch home" className="min-w-0 shrink">
                        <BrandMark />
                    </Link>
                    <nav className="flex shrink-0 items-center gap-0.5 sm:gap-2">
                        <AppearanceToggleDropdown />
                        <Button variant="ghost" asChild className="hidden sm:inline-flex">
                            <Link href="/join">Get a token</Link>
                        </Button>
                        {auth.user ? (
                            <Button asChild className="px-3 sm:px-4">
                                <Link href="/dashboard">
                                    <span className="sm:hidden">Dashboard</span>
                                    <span className="hidden sm:inline">Open dashboard</span>
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button variant="ghost" asChild>
                                    <Link href="/login">Log in</Link>
                                </Button>
                                <Button asChild>
                                    <Link href="/register">Sign up</Link>
                                </Button>
                            </>
                        )}
                    </nav>
                </div>
            </header>
            <main className={cn('flex-1', !bare && 'mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12')}>{children}</main>
            <footer className="bg-card border-t">
                <div className="text-muted-foreground mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-8 text-sm sm:px-6 lg:px-8">
                    <BrandMark className="text-base" />
                    <p>Clinic queues without the crowded waiting room.</p>
                    <nav className="flex gap-5">
                        <Link href="/join" className="hover:text-foreground">
                            Get a token
                        </Link>
                        <Link href="/login" className="hover:text-foreground">
                            Staff log in
                        </Link>
                        <Link href="/register" className="hover:text-foreground">
                            Register a clinic
                        </Link>
                    </nav>
                </div>
            </footer>
            <FlashToaster />
        </div>
    );
}

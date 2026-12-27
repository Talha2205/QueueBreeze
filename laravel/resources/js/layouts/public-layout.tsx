import AppearanceToggleDropdown from '@/components/appearance-dropdown';
import { BrandMark } from '@/components/brand-mark';
import { FlashToaster } from '@/components/flash-toaster';
import { Button } from '@/components/ui/button';
import { setLocale, useLocale } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { type ReactNode } from 'react';

/** Shell for patient-facing and marketing pages: wide header with sign-in, content, footer. */
export default function PublicLayout({ children, bare = false }: { children: ReactNode; bare?: boolean }) {
    const { auth } = usePage<SharedData>().props;
    const { locale, dir, t } = useLocale();

    return (
        <div lang={locale} dir={dir} className="bg-background flex min-h-svh flex-col">
            <header className="bg-card/85 sticky top-0 z-30 border-b backdrop-blur">
                <div className="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-2 px-3 sm:gap-4 sm:px-6 lg:px-8">
                    <Link href="/" aria-label={t.layout.home} className="min-w-0 shrink">
                        <BrandMark />
                    </Link>
                    <nav className="flex shrink-0 items-center gap-0.5 sm:gap-2">
                        <Button
                            variant="ghost"
                            lang={locale === 'en' ? 'ur' : 'en'}
                            className="px-2.5 sm:px-3"
                            onClick={() => setLocale(locale === 'en' ? 'ur' : 'en')}
                        >
                            {locale === 'en' ? 'اردو' : 'English'}
                        </Button>
                        <AppearanceToggleDropdown />
                        <Button variant="ghost" asChild className="hidden sm:inline-flex">
                            <Link href="/join">{t.layout.getToken}</Link>
                        </Button>
                        {auth.user ? (
                            <Button asChild className="px-3 sm:px-4">
                                <Link href="/dashboard">
                                    <span className="sm:hidden">{t.layout.dashboard}</span>
                                    <span className="hidden sm:inline">{t.layout.openDashboard}</span>
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button variant="ghost" asChild className="px-2.5 sm:px-4">
                                    <Link href="/login">{t.layout.logIn}</Link>
                                </Button>
                                <Button asChild className="hidden sm:inline-flex">
                                    <Link href="/register">{t.layout.signUp}</Link>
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
                    <p>{t.layout.tagline}</p>
                    <nav className="flex flex-wrap gap-x-5 gap-y-2">
                        <Link href="/join" className="hover:text-foreground">
                            {t.layout.getToken}
                        </Link>
                        <Link href="/login" className="hover:text-foreground">
                            {t.layout.staffLogIn}
                        </Link>
                        <Link href="/register" className="hover:text-foreground">
                            {t.layout.registerClinic}
                        </Link>
                    </nav>
                </div>
            </footer>
            <FlashToaster />
        </div>
    );
}

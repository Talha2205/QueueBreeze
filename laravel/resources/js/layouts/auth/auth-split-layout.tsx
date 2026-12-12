import AppearanceToggleDropdown from '@/components/appearance-dropdown';
import { BrandMark } from '@/components/brand-mark';
import { TokenTicket } from '@/components/brand/token-ticket';
import { ComingSoonBadge } from '@/components/coming-soon-badge';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { BellRing, MessageCircle, MessageSquareText } from 'lucide-react';
import { type ReactNode } from 'react';

interface AuthLayoutProps {
    children: ReactNode;
    title?: string;
    description?: string;
    wide?: boolean;
}

const QUEUE = [
    { token: 'A014', name: 'Called', tone: 'bg-token text-token-foreground' },
    { token: 'A015', name: 'Next', tone: 'bg-white/15 text-white' },
    { token: 'A016', name: '2nd', tone: 'bg-white/10 text-white/80' },
    { token: 'A017', name: '3rd', tone: 'bg-white/10 text-white/70' },
];

/** Landscape sign-in: a navy panel showing the product on the left, the form on the right. */
export default function AuthSplitLayout({ children, title, description, wide = false }: AuthLayoutProps) {
    const { smsAvailable } = usePage<SharedData>().props;
    return (
        <div className="bg-background grid min-h-svh lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            <aside className="relative hidden overflow-hidden bg-[#0e1b33] p-10 text-white lg:flex lg:flex-col xl:p-14">
                <div
                    aria-hidden
                    className="pointer-events-none absolute -top-40 -right-40 size-[32rem] rounded-full bg-[radial-gradient(circle,rgba(51,70,211,0.55),transparent_65%)]"
                />
                <Link href="/" className="relative z-10">
                    <BrandMark inverted />
                </Link>

                <div className="relative z-10 my-auto max-w-md py-12">
                    <h2 className="text-4xl leading-[1.1] font-bold tracking-tight xl:text-5xl">Your waiting room, on every patient's phone.</h2>
                    <p className="mt-5 text-lg text-white/70">
                        Patients take a token online, follow the line live and come back when they're nearly up. Your front desk runs the queue from
                        one screen.
                    </p>

                    <div className="mt-10 grid grid-cols-[auto_1fr] items-center gap-6">
                        <TokenTicket number="A014" label="Now serving" size="sm" className="w-40 -rotate-3 shadow-2xl shadow-black/40" />
                        <ol className="space-y-2">
                            {QUEUE.map((row) => (
                                <li key={row.token} className={cn('flex items-center justify-between rounded-lg px-4 py-2.5 text-sm', row.tone)}>
                                    <span className="font-display font-bold tabular-nums">{row.token}</span>
                                    <span className="font-medium">{row.name}</span>
                                </li>
                            ))}
                        </ol>
                    </div>
                </div>

                <ul className="relative z-10 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/70">
                    <li className="flex items-center gap-2">
                        <MessageSquareText className="size-4" /> SMS updates
                        {!smsAvailable && <ComingSoonBadge className="bg-white/15 text-white" />}
                    </li>
                    <li className="flex items-center gap-2">
                        <MessageCircle className="size-4" /> WhatsApp updates
                    </li>
                    <li className="flex items-center gap-2">
                        <BellRing className="size-4" /> Browser push alerts
                    </li>
                </ul>
            </aside>

            <div className="flex flex-col px-4 py-8 sm:px-8 lg:px-12">
                <div className="flex items-center justify-between">
                    <Link href="/" className="lg:hidden">
                        <BrandMark />
                    </Link>
                    <AppearanceToggleDropdown className="ml-auto" />
                </div>
                <div className={cn('mx-auto my-auto w-full py-10', wide ? 'max-w-xl' : 'max-w-md')}>
                    <div className="mb-8">
                        <h1 className="text-3xl font-bold tracking-tight">{title}</h1>
                        {description && <p className="text-muted-foreground mt-2">{description}</p>}
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}

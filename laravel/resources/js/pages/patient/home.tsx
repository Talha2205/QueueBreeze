import { ClinicBackdrop } from '@/components/brand/clinic-backdrop';
import { TokenTicket } from '@/components/brand/token-ticket';
import { ComingSoonBadge } from '@/components/coming-soon-badge';
import { Reveal } from '@/components/reveal';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/public-layout';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { BarChart3, BellRing, Globe2, Megaphone, MessageCircle, MessageSquareText, Printer, QrCode, Star, UserPlus } from 'lucide-react';

const BOARD = [
    { doctor: 'Dr. Ayesha Khan', specialty: 'General physician', serving: 'A014', waiting: 6, wait: '35–45 min' },
    { doctor: 'Dr. Bilal Ahmed', specialty: 'Paediatrics', serving: 'B007', waiting: 3, wait: '15–20 min' },
    { doctor: 'Dr. Sana Malik', specialty: 'Dermatology', serving: 'C003', waiting: 0, wait: 'No wait' },
];

const STEPS = [
    { title: 'Pick your doctor', text: 'See who is seeing patients today, the token being served and how long the line is.' },
    { title: 'Leave your number', text: 'Your name and mobile, from any country. We send your updates on WhatsApp.' },
    { title: 'Come back on time', text: 'Your token page moves with the line, and we message you when you are nearly up.' },
];

const DESK = [
    { icon: Megaphone, title: 'Call the next patient', text: 'One click calls the next token and messages them.' },
    { icon: UserPlus, title: 'Walk-ins', text: 'Add people at the desk. They join the same line.' },
    { icon: Star, title: 'Priority patients', text: 'Move elderly or urgent patients up using your rule.' },
    { icon: QrCode, title: 'QR check-in', text: 'Scan the code on a patient’s phone when they arrive.' },
    { icon: Printer, title: 'Printed token slips', text: 'Hand a slip to anyone without a phone.' },
    { icon: BarChart3, title: 'Daily reports', text: 'Patients seen, average wait and no-shows per doctor.' },
];

const SETUP = ['Create your admin account', 'Add your doctors', 'Share the link with patients'];

export default function Home() {
    const { auth, smsAvailable } = usePage<SharedData>().props;
    const steps = smsAvailable
        ? STEPS.map((step, index) =>
              index === 1 ? { ...step, text: 'Your name and mobile, from any country. Choose SMS or WhatsApp for updates.' } : step,
          )
        : STEPS;

    return (
        <PublicLayout bare>
            <Head title="Wait from anywhere" />

            {/* Fills the first screen under the sticky header (4rem plus its border). */}
            <section className="relative flex min-h-[calc(100svh-4rem-1px)] items-center overflow-hidden border-b">
                <ClinicBackdrop />
                {/* Solid enough under the text to read it, clearer towards the board. */}
                <div aria-hidden className="from-background via-background/90 to-background/55 absolute inset-0 bg-linear-to-r" />
                <div className="relative mx-auto grid w-full max-w-7xl items-center gap-14 px-4 py-14 sm:px-6 lg:grid-cols-[1fr_minmax(0,34rem)] lg:px-8 lg:py-24">
                    <div className="max-w-xl">
                        <h1 className="text-5xl leading-[1.04] font-extrabold tracking-tight text-balance sm:text-6xl">
                            Wait from anywhere, not the waiting room.
                        </h1>
                        <p className="text-muted-foreground mt-6 text-lg text-pretty sm:text-xl">
                            Take a token for your doctor online, watch the line move on your phone, and walk in when it is nearly your turn.
                        </p>
                        <div className="mt-9 flex flex-wrap gap-3">
                            <Button size="lg" asChild>
                                <Link href="/join">Get a token</Link>
                            </Button>
                            <Button size="lg" variant="outline" asChild>
                                <Link href={auth.user ? '/dashboard' : '/register'}>{auth.user ? 'Open dashboard' : 'Register your clinic'}</Link>
                            </Button>
                        </div>
                        <ul className="text-muted-foreground mt-10 flex flex-wrap gap-x-6 gap-y-3 text-sm font-medium">
                            <li className="flex items-center gap-2">
                                <MessageSquareText className="text-primary size-4" /> SMS updates
                                {!smsAvailable && <ComingSoonBadge />}
                            </li>
                            <li className="flex items-center gap-2">
                                <MessageCircle className="text-success size-4" /> WhatsApp updates
                            </li>
                            <li className="flex items-center gap-2">
                                <Globe2 className="text-primary size-4" /> Mobile numbers from any country
                            </li>
                        </ul>
                    </div>

                    <LiveBoard />
                </div>
            </section>

            <section className="mx-auto w-full max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
                <div className="grid gap-12 lg:grid-cols-[minmax(0,22rem)_1fr]">
                    <Reveal>
                        <h2 className="text-3xl font-bold tracking-tight sm:text-4xl">Three steps for patients</h2>
                        <p className="text-muted-foreground mt-4 text-lg">No app to install and no account to make. It works in any phone browser.</p>
                    </Reveal>
                    <Reveal>
                        <ol className="grid gap-px overflow-hidden rounded-2xl border bg-[var(--border)] sm:grid-cols-3">
                            {steps.map((step, index) => (
                                <li key={step.title} className="bg-card p-7">
                                    <Reveal delay={index * 150}>
                                        <span className="font-display text-primary text-5xl font-extrabold tabular-nums">{index + 1}</span>
                                        <h3 className="mt-5 text-lg font-bold">{step.title}</h3>
                                        <p className="text-muted-foreground mt-2">{step.text}</p>
                                    </Reveal>
                                </li>
                            ))}
                        </ol>
                    </Reveal>
                </div>
            </section>

            <section className="bg-card border-y">
                <div className="mx-auto grid w-full max-w-7xl gap-14 px-4 py-20 sm:px-6 lg:grid-cols-2 lg:px-8">
                    <div>
                        <Reveal>
                            <h2 className="text-3xl font-bold tracking-tight sm:text-4xl">The whole front desk on one screen</h2>
                            <p className="text-muted-foreground mt-4 max-w-lg text-lg">
                                Receptionists run every doctor’s line, and patients get their updates without anyone picking up a phone.
                            </p>
                        </Reveal>
                        <dl className="mt-10 grid gap-x-8 gap-y-7 sm:grid-cols-2">
                            {DESK.map(({ icon: Icon, title, text }, index) => (
                                <Reveal key={title} delay={(index % 2) * 120} className="flex gap-4">
                                    <dt className="bg-accent text-accent-foreground flex size-10 shrink-0 items-center justify-center rounded-lg">
                                        <Icon className="size-5" />
                                        <span className="sr-only">{title}</span>
                                    </dt>
                                    <dd>
                                        <p className="font-semibold">{title}</p>
                                        <p className="text-muted-foreground mt-0.5 text-sm">{text}</p>
                                    </dd>
                                </Reveal>
                            ))}
                        </dl>
                    </div>
                    <MessagePreview />
                </div>
            </section>

            {!auth.user && (
                <section className="mx-auto w-full max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
                    <SetupTicket />
                </section>
            )}
        </PublicLayout>
    );
}

/** A clinic's live queue board, the thing patients actually look at, with their own token on top. */
function LiveBoard() {
    return (
        <div className="relative pb-24">
            <div className="bg-card overflow-hidden rounded-2xl border shadow-[0_24px_60px_-24px_rgba(32,19,11,0.45)]">
                <div className="flex items-center justify-between border-b px-6 py-4">
                    <div>
                        <p className="font-display font-bold">City Care Clinic</p>
                        <p className="text-muted-foreground text-xs">Today’s queues</p>
                    </div>
                    <span className="bg-success-soft text-success flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold">
                        <span className="bg-success size-1.5 animate-pulse rounded-full motion-reduce:animate-none" /> Live
                    </span>
                </div>
                <ul className="divide-y">
                    {BOARD.map((row) => (
                        <li key={row.doctor} className="grid grid-cols-[1fr_auto_auto] items-center gap-5 px-6 py-4">
                            <div className="min-w-0">
                                <p className="truncate font-semibold">{row.doctor}</p>
                                <p className="text-muted-foreground truncate text-sm">{row.specialty}</p>
                            </div>
                            <div className="text-right">
                                <p className="text-muted-foreground text-xs">Serving</p>
                                <p className="font-display text-lg font-bold tabular-nums">{row.serving}</p>
                            </div>
                            <div className="w-20 text-right">
                                <p className="text-muted-foreground text-xs">{row.waiting} waiting</p>
                                <p className={cn('text-sm font-semibold', row.waiting === 0 && 'text-success')}>{row.wait}</p>
                            </div>
                        </li>
                    ))}
                </ul>
            </div>
            <TokenTicket
                number="A019"
                caption="5 ahead of you, about 30 min"
                size="sm"
                className="absolute right-4 bottom-0 w-56 rotate-[-4deg] px-6 py-5 shadow-[0_20px_40px_-12px_rgba(58,36,0,0.45)] sm:-right-4"
            />
        </div>
    );
}

/** The invitation to register, as a token ticket whose stub tears off when it scrolls into view. */
function SetupTicket() {
    return (
        <Reveal className="text-token-foreground flex flex-col lg:flex-row">
            <div className="bg-token ticket-edge-end flex-1 rounded-t-3xl px-7 pt-10 pb-12 sm:px-12 lg:rounded-l-3xl lg:rounded-tr-none lg:py-14 lg:pr-16">
                <h2 className="max-w-lg text-4xl leading-[1.05] font-extrabold tracking-tight text-balance sm:text-5xl">
                    Set up your clinic in two minutes
                </h2>
                <ol className="mt-8 grid gap-x-8 gap-y-4 sm:grid-cols-3">
                    {SETUP.map((step, index) => (
                        <li key={step} className="border-token-foreground/30 flex items-baseline gap-3 border-t-2 pt-3 font-semibold">
                            <span className="font-display text-2xl font-extrabold tabular-nums">{index + 1}</span>
                            {step}
                        </li>
                    ))}
                </ol>
                <div className="mt-9 flex flex-wrap items-center gap-3">
                    <Button
                        size="lg"
                        className="bg-token-foreground text-token hover:bg-token-foreground/85 focus-visible:ring-token-foreground ring-offset-token shadow-none"
                        asChild
                    >
                        <Link href="/register">Register your clinic</Link>
                    </Button>
                    <Button
                        size="lg"
                        variant="ghost"
                        className="hover:bg-token-foreground/10 hover:text-token-foreground focus-visible:ring-token-foreground ring-offset-token"
                        asChild
                    >
                        <Link href="/login">Log in</Link>
                    </Button>
                </div>
            </div>
            <div
                aria-hidden
                className="bg-token ticket-edge-start flex flex-col items-center justify-center rounded-b-3xl px-10 pt-12 pb-10 text-center transition-[rotate,translate] delay-300 duration-700 ease-out group-data-[shown=true]/reveal:translate-y-2 group-data-[shown=true]/reveal:rotate-1 motion-reduce:transition-none lg:w-80 lg:origin-bottom-left lg:rounded-r-3xl lg:rounded-bl-none lg:group-data-[shown=true]/reveal:translate-x-2 lg:group-data-[shown=true]/reveal:translate-y-0 lg:group-data-[shown=true]/reveal:rotate-3"
            >
                <p className="font-medium">Your first token</p>
                <p className="font-display mt-2 text-7xl leading-none font-extrabold tracking-tight tabular-nums">A001</p>
                <p className="mt-4 font-medium">Ready for your first patient</p>
            </div>
        </Reveal>
    );
}

/** What the patient receives on WhatsApp while they wait. */
function MessagePreview() {
    return (
        <Reveal className="bg-background flex flex-col justify-center gap-4 rounded-2xl border p-6 sm:p-10">
            <p className="text-muted-foreground text-sm font-medium">What patients receive</p>
            {[
                {
                    icon: MessageCircle,
                    channel: 'WhatsApp',
                    time: '10:02',
                    text: 'QueueCinch: Token A019 confirmed with Dr. Ayesha Khan. You are 6th in line. Estimated wait: 35–45 minutes.',
                },
                {
                    icon: MessageCircle,
                    channel: 'WhatsApp',
                    time: '10:31',
                    text: 'Your turn is approaching. You are currently 3rd in line. Please return to the clinic. Token A019.',
                },
                { icon: BellRing, channel: 'Push', time: '10:44', text: 'It’s your turn. Please go to Dr. Ayesha Khan’s room now.' },
            ].map((message, index) => (
                <Reveal
                    key={message.time}
                    delay={index * 200}
                    className="bg-card max-w-md rounded-2xl rounded-tl-sm border p-4 shadow-xs odd:self-start even:ml-8"
                >
                    <p className="text-muted-foreground flex items-center gap-1.5 text-xs font-medium">
                        <message.icon className="size-3.5" /> {message.channel} · {message.time}
                    </p>
                    <p className="mt-1.5 text-sm">{message.text}</p>
                </Reveal>
            ))}
        </Reveal>
    );
}

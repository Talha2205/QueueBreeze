import { ClinicBackdrop } from '@/components/brand/clinic-backdrop';
import { ComingSoonBadge } from '@/components/coming-soon-badge';
import { Reveal } from '@/components/reveal';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/public-layout';
import { useLocale } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import {
    BarChart3,
    ChevronDown,
    Megaphone,
    MessageCircle,
    MessageSquareText,
    Printer,
    QrCode,
    Smartphone,
    Star,
    Ticket,
    UserPlus,
} from 'lucide-react';

/**
 * One example runs through the whole page: A014 is with the doctor, A019 has 4 people ahead (A015 to A018), and at
 * 10 minutes each the app estimates 40–50 minutes. Keep the texts in lang/ and the staff screenshot in step with it.
 */
const MY_TOKEN = 'A019';
const SERVING = ['A014', 'B007', 'C003'];

const DESK_ICONS = { call: Megaphone, walkIn: UserPlus, priority: Star, qr: QrCode, slip: Printer, reports: BarChart3 };

interface About {
    team?: string;
    university?: string;
    supervisor?: string;
    email?: string;
}

const SECTION = 'mx-auto w-full max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8';
const HEADING = 'text-3xl font-bold tracking-tight text-balance sm:text-4xl';
/** Body text on this page: darker than muted text, so it stays comfortable on a phone. */
const BODY = 'text-foreground/80';

export default function Home({ about }: { about: About }) {
    const { auth, smsAvailable } = usePage<SharedData>().props;
    const { t } = useLocale();
    const home = t.home;

    return (
        <PublicLayout bare>
            <Head title={home.title} />

            {/* On large screens it fills the first screen under the sticky header (4rem plus its border). */}
            <section className="relative overflow-hidden border-b lg:flex lg:min-h-[calc(100svh-4rem-1px)] lg:items-center">
                {/* Left out on phones, where the picture could only show as cut-off pieces. */}
                <div aria-hidden className="hidden lg:block">
                    <ClinicBackdrop className="rtl:-scale-x-100" />
                    <div className="from-background to-background/40 absolute inset-0 bg-linear-to-r from-45% rtl:bg-linear-to-l" />
                </div>
                <div className="relative mx-auto grid w-full max-w-7xl items-center gap-10 px-4 pt-8 pb-12 sm:px-6 sm:pt-14 lg:grid-cols-[1fr_minmax(0,34rem)] lg:gap-14 lg:px-8 lg:py-16">
                    <div className="max-w-xl">
                        <h1 className="text-[2.6rem] leading-[1.05] font-extrabold tracking-tight sm:text-6xl">
                            {home.headline.map((line) => (
                                <span key={line} className="block">
                                    {line}
                                </span>
                            ))}
                        </h1>
                        <p className={cn('mt-4 text-lg text-pretty sm:mt-6 sm:text-xl', BODY)}>{home.intro}</p>
                        <div className="mt-6 flex flex-wrap gap-3 sm:mt-8">
                            <Button size="lg" asChild>
                                <Link href="/join">{home.getToken}</Link>
                            </Button>
                            <Button size="lg" variant="outline" asChild>
                                <Link href={auth.user ? '/dashboard' : '/register'}>{auth.user ? home.openDashboard : home.registerClinic}</Link>
                            </Button>
                        </div>
                        <ul className={cn('mt-8 grid gap-3 font-medium', BODY)}>
                            <li className="flex items-center gap-2.5">
                                <MessageCircle className="text-success size-5 shrink-0" /> {home.whatsappAlert}
                            </li>
                            <li className="flex items-center gap-2.5">
                                <Smartphone className="text-primary size-5 shrink-0" /> {home.anyNumber}
                            </li>
                            <li className="flex items-center gap-2.5">
                                <MessageSquareText className="text-primary size-5 shrink-0" /> {home.smsAlert}
                                {!smsAvailable && <ComingSoonBadge label={t.comingSoon} />}
                            </li>
                        </ul>
                    </div>

                    <LiveBoard />
                </div>
            </section>

            <section className={cn(SECTION, 'grid items-center gap-10 lg:grid-cols-2 lg:gap-16')}>
                <Reveal>
                    <img
                        src="/images/busy-clinic.svg"
                        alt={home.problem.imageAlt}
                        width={1600}
                        height={1000}
                        loading="lazy"
                        className="h-auto w-full rounded-2xl border"
                    />
                </Reveal>
                <Reveal>
                    <h2 className={HEADING}>{home.problem.title}</h2>
                    <p className={cn('mt-4 text-lg', BODY)}>{home.problem.text}</p>
                    <PointList points={home.problem.points} className="mt-8 grid gap-6" />
                </Reveal>
            </section>

            <section className="bg-card border-y">
                <div className={cn(SECTION, 'grid gap-10 lg:grid-cols-[minmax(0,22rem)_1fr] lg:gap-12')}>
                    <Reveal>
                        <h2 className={HEADING}>{home.steps.title}</h2>
                        <p className={cn('mt-4 text-lg', BODY)}>{home.steps.text}</p>
                    </Reveal>
                    <Reveal>
                        <ol className="grid gap-px overflow-hidden rounded-2xl border bg-[var(--border)] sm:grid-cols-3">
                            {home.steps.items.map((step, index) => (
                                <li key={step.title} className="bg-background p-7">
                                    <span className="font-display text-primary text-5xl leading-none font-extrabold tabular-nums">{index + 1}</span>
                                    <h3 className="mt-5 text-lg font-bold">{step.title}</h3>
                                    <p className={cn('mt-2', BODY)}>{step.text}</p>
                                </li>
                            ))}
                        </ol>
                    </Reveal>
                </div>
            </section>

            <section className={cn(SECTION, 'grid gap-12 lg:grid-cols-2 lg:gap-14')}>
                <div>
                    <Reveal>
                        <h2 className={HEADING}>{home.desk.title}</h2>
                        <p className={cn('mt-4 max-w-lg text-lg', BODY)}>{home.desk.text}</p>
                    </Reveal>
                    <ul className="mt-10 grid gap-x-8 gap-y-7 sm:grid-cols-2">
                        {(Object.keys(DESK_ICONS) as (keyof typeof DESK_ICONS)[]).map((key) => {
                            const Icon = DESK_ICONS[key];
                            return (
                                <li key={key} className="flex gap-4">
                                    <span className="bg-accent text-accent-foreground flex size-11 shrink-0 items-center justify-center rounded-lg">
                                        <Icon className="size-5" />
                                    </span>
                                    <div>
                                        <h3 className="text-lg font-semibold">{home.desk.items[key].title}</h3>
                                        <p className={cn('mt-0.5', BODY)}>{home.desk.items[key].text}</p>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                </div>
                <MessagePreview smsAvailable={smsAvailable} />
            </section>

            <section className="bg-card border-y">
                <div className={SECTION}>
                    <Reveal className="max-w-2xl">
                        <h2 className={HEADING}>{home.clinics.title}</h2>
                        <p className={cn('mt-4 text-lg', BODY)}>{home.clinics.text}</p>
                    </Reveal>
                    <PointList points={home.clinics.points} className="mt-10 grid gap-x-10 gap-y-6 md:grid-cols-3" />
                    <Reveal className="mt-10">
                        <figure>
                            <picture>
                                <source media="(max-width: 639px)" srcSet="/images/staff-check-in-phone.webp" width={780} height={1151} />
                                <img
                                    src="/images/staff-check-in.webp"
                                    alt={home.clinics.imageAlt}
                                    width={2560}
                                    height={1669}
                                    loading="lazy"
                                    className="mx-auto h-auto w-full max-w-sm rounded-2xl border shadow-xl sm:max-w-none"
                                />
                            </picture>
                            <figcaption className="text-muted-foreground mt-4 text-center text-sm">{home.clinics.caption}</figcaption>
                        </figure>
                    </Reveal>
                </div>
            </section>

            <section className={cn(SECTION, 'grid gap-10 lg:grid-cols-[1fr_24rem] lg:gap-16')}>
                <Reveal>
                    <h2 className={HEADING}>{home.privacy.title}</h2>
                    <p className={cn('mt-4 text-lg', BODY)}>{home.privacy.text}</p>
                    <PointList points={home.privacy.points} className="mt-8 grid gap-6 sm:grid-cols-3" />
                </Reveal>
                <Reveal className="bg-card self-start rounded-2xl border p-7">
                    <h2 className="text-lg font-semibold">{home.pricing.title}</h2>
                    <p className="font-display text-primary mt-2 text-3xl font-extrabold tracking-tight">{home.pricing.price}</p>
                    <p className={cn('mt-3', BODY)}>{home.pricing.text}</p>
                </Reveal>
            </section>

            <section className="bg-card border-y">
                <div className={cn(SECTION, 'grid gap-8 lg:grid-cols-[minmax(0,22rem)_1fr] lg:gap-12')}>
                    <h2 className={HEADING}>{home.faq.title}</h2>
                    <div className="divide-y border-y">
                        {home.faq.items.map(({ q, a }, index) => (
                            <details key={index} className="group/faq">
                                <summary className="flex cursor-pointer list-none items-center justify-between gap-4 py-5 text-lg font-semibold [&::-webkit-details-marker]:hidden">
                                    {q}
                                    <ChevronDown className="text-primary size-5 shrink-0 transition-transform group-open/faq:rotate-180" />
                                </summary>
                                <p className={cn('max-w-2xl pb-6', BODY)}>{a}</p>
                            </details>
                        ))}
                    </div>
                </div>
            </section>

            {!auth.user && (
                <section className={SECTION}>
                    <SetupTicket />
                </section>
            )}

            <AboutSection about={about} divided={!auth.user} />
        </PublicLayout>
    );
}

function PointList({ points, className }: { points: { title: string; text: string }[]; className?: string }) {
    return (
        <ul className={className}>
            {points.map((point) => (
                <li key={point.title} className="border-primary border-s-2 ps-4">
                    <h3 className="text-lg font-semibold">{point.title}</h3>
                    <p className={cn('mt-1', BODY)}>{point.text}</p>
                </li>
            ))}
        </ul>
    );
}

/** A clinic's live queue board, the thing patients actually look at, with their own token attached to its doctor. */
function LiveBoard() {
    const { board } = useLocale().t.home;

    return (
        <div className="bg-card overflow-hidden rounded-2xl border shadow-[0_24px_60px_-24px_rgba(15,23,42,0.35)]">
            <div className="flex items-center justify-between border-b px-4 py-4 sm:px-6">
                <div>
                    <p className="font-display font-bold">{board.clinic}</p>
                    <p className="text-muted-foreground text-sm">{board.today}</p>
                </div>
                <span className="bg-success-soft text-success flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold">
                    <span className="bg-success size-1.5 animate-pulse rounded-full motion-reduce:animate-none" /> {board.live}
                </span>
            </div>
            <ul className="divide-y">
                {board.doctors.map((doctor, index) => (
                    <li key={doctor.name} className="px-4 py-4 sm:px-6">
                        <div className="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-2 sm:grid-cols-[1fr_5.5rem_8rem]">
                            <div className="min-w-0">
                                <p className="font-semibold">{doctor.name}</p>
                                <p className="text-muted-foreground text-sm">{doctor.specialty}</p>
                            </div>
                            <div className="text-end">
                                <p className="text-muted-foreground text-sm">{board.serving}</p>
                                <p className="font-display text-lg font-bold tabular-nums">{SERVING[index]}</p>
                            </div>
                            <p className="col-span-2 flex justify-between gap-3 text-sm sm:col-span-1 sm:block sm:text-end">
                                <span className="text-muted-foreground sm:block">{index === 0 ? board.ahead : doctor.line}</span>
                                <span className="font-semibold sm:block sm:text-base">{index === 0 ? board.wait : doctor.wait}</span>
                            </p>
                        </div>
                        {index === 0 && (
                            <div className="ticket-notch bg-token text-token-foreground mt-3 flex items-center justify-between gap-4 rounded-xl px-6 py-3">
                                <span className="flex items-center gap-2.5 text-sm font-medium">
                                    <Ticket className="size-5 shrink-0" /> {board.yourToken}
                                </span>
                                <span className="font-display text-3xl leading-none font-extrabold tabular-nums">{MY_TOKEN}</span>
                            </div>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}

/** The invitation to register, as a token ticket whose stub tears off when it scrolls into view. */
function SetupTicket() {
    const { home } = useLocale().t;

    return (
        <Reveal className="text-token-foreground flex flex-col lg:flex-row rtl:lg:flex-row-reverse">
            <div className="bg-token ticket-edge-end flex-1 rounded-t-3xl px-6 pt-10 pb-12 sm:px-12 lg:rounded-l-3xl lg:rounded-tr-none lg:py-14 lg:pr-16">
                <h2 className="max-w-lg text-4xl leading-[1.05] font-extrabold tracking-tight text-balance text-white sm:text-5xl">
                    {home.setup.title}
                </h2>
                <ol className="mt-8 grid gap-x-8 gap-y-4 sm:grid-cols-3">
                    {home.setup.steps.map((step, index) => (
                        <li
                            key={step}
                            className="flex items-baseline gap-3 border-t-2 border-white/50 pt-3 text-lg leading-snug font-semibold text-white"
                        >
                            <span className="font-display text-2xl font-extrabold tabular-nums">{index + 1}</span>
                            {step}
                        </li>
                    ))}
                </ol>
                <div className="mt-9 flex flex-wrap items-center gap-3">
                    <Button
                        size="lg"
                        className="ring-offset-token bg-white text-teal-800 shadow-none hover:bg-white/90 focus-visible:ring-white"
                        asChild
                    >
                        <Link href="/register">{home.registerClinic}</Link>
                    </Button>
                    <Button
                        size="lg"
                        variant="ghost"
                        className="ring-offset-token text-white hover:bg-white/15 hover:text-white focus-visible:ring-white"
                        asChild
                    >
                        <Link href="/login">{home.logIn}</Link>
                    </Button>
                </div>
            </div>
            <div
                aria-hidden
                className="bg-token ticket-edge-start flex flex-col items-center justify-center rounded-b-3xl px-10 pt-12 pb-10 text-center transition-[rotate,translate] delay-300 duration-700 ease-out group-data-[shown=true]/reveal:translate-y-2 motion-reduce:transition-none lg:w-80 lg:origin-bottom-left lg:rounded-r-3xl lg:rounded-bl-none lg:group-data-[shown=true]/reveal:translate-x-2 lg:group-data-[shown=true]/reveal:translate-y-0 lg:group-data-[shown=true]/reveal:rotate-3"
            >
                <p className="font-medium">{home.setup.stubTop}</p>
                <p className="font-display mt-2 text-7xl leading-none font-extrabold tracking-tight tabular-nums">A001</p>
                <p className="mt-4 font-medium">{home.setup.stubBottom}</p>
            </div>
        </Reveal>
    );
}

/** What the patient sees while they wait: one message to the phone, the rest on the token page. */
function MessagePreview({ smsAvailable }: { smsAvailable: boolean }) {
    const { messages } = useLocale().t.home;
    const items = [
        { icon: Ticket, channel: messages.page, time: '10:02', text: messages.confirmed },
        { icon: MessageCircle, channel: messages.phone(smsAvailable), time: '10:25', text: messages.approaching, phone: true },
        { icon: Ticket, channel: messages.page, time: '10:46', text: messages.called },
    ];

    return (
        <Reveal className="bg-card flex flex-col justify-center gap-4 rounded-2xl border p-5 sm:p-10">
            <h3 className="text-lg font-semibold">{messages.title}</h3>
            {items.map((message) => (
                <div
                    key={message.time}
                    className={cn(
                        'max-w-md rounded-2xl rounded-ss-sm border p-4',
                        message.phone ? 'bg-success-soft border-success/30 ms-4 sm:ms-8' : 'bg-background',
                    )}
                >
                    <p className={cn('flex items-center gap-1.5 text-sm font-medium', message.phone ? 'text-success' : 'text-muted-foreground')}>
                        <message.icon className="size-4" /> {message.channel} · {message.time}
                    </p>
                    <p className="mt-1.5">{message.text}</p>
                </div>
            ))}
            <p className={cn('text-sm', BODY)}>{messages.note}</p>
        </Reveal>
    );
}

/** Team, university, supervisor and email come from config/about.php; empty ones are left out. */
function AboutSection({ about, divided }: { about: About; divided: boolean }) {
    const text = useLocale().t.home.about;
    const rows = (['team', 'university', 'supervisor', 'email'] as const).filter((key) => about[key]);

    return (
        <section className={cn(divided && 'border-t')}>
            <div className={cn(SECTION, 'grid gap-8 lg:grid-cols-2 lg:gap-16')}>
                <div>
                    <h2 className={HEADING}>{text.title}</h2>
                    <p className={cn('mt-4 text-lg', BODY)}>{text.text}</p>
                </div>
                {rows.length > 0 && (
                    <dl className="grid content-start gap-5 sm:grid-cols-2">
                        {rows.map((key) => (
                            <div key={key}>
                                <dt className="text-muted-foreground text-sm">{text[key]}</dt>
                                <dd className="mt-0.5 font-semibold">
                                    {key === 'email' ? (
                                        <a href={`mailto:${about.email}`} className="text-primary underline underline-offset-4">
                                            {about.email}
                                        </a>
                                    ) : (
                                        about[key]
                                    )}
                                </dd>
                            </div>
                        ))}
                    </dl>
                )}
            </div>
        </section>
    );
}

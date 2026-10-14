import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/public-layout';
import { Head, Link } from '@inertiajs/react';
import { BellRing, ClipboardList, MessageCircle, MessageSquareText, Stethoscope } from 'lucide-react';

const steps = [
    { icon: Stethoscope, title: 'Choose your doctor', text: 'See who is serving now and how long the wait is.' },
    { icon: ClipboardList, title: 'Enter your details', text: 'Your name and mobile number. We send updates by SMS or WhatsApp.' },
    { icon: BellRing, title: 'Track your turn', text: 'Your token page updates live and alerts you when you are called.' },
];

export default function Home() {
    return (
        <PublicLayout>
            <Head title="Wait from anywhere" />
            <section className="mx-auto max-w-2xl py-10 text-center sm:py-16">
                <h1 className="text-4xl font-bold tracking-tight text-balance sm:text-5xl">Wait from anywhere, not the waiting room.</h1>
                <p className="text-muted-foreground mx-auto mt-4 max-w-xl text-lg text-pretty">
                    Get a token for your doctor online, follow the queue live on your phone, and come back when it is almost your turn.
                </p>
                <div className="mt-8 flex justify-center gap-3">
                    <Button size="lg" asChild>
                        <Link href="/join">Get a token</Link>
                    </Button>
                </div>
                <div className="text-muted-foreground mt-6 flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm">
                    <span className="inline-flex items-center gap-1.5">
                        <MessageSquareText className="size-4" /> SMS updates
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                        <MessageCircle className="size-4" /> WhatsApp updates
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                        <BellRing className="size-4" /> Browser push alerts
                    </span>
                </div>
            </section>
            <ol className="grid gap-4 sm:grid-cols-3">
                {steps.map(({ icon: Icon, title, text }, index) => (
                    <li key={title}>
                        <Card className="h-full">
                            <CardContent className="space-y-2">
                                <div className="flex items-center gap-3">
                                    <span className="bg-primary text-primary-foreground flex size-8 items-center justify-center rounded-full text-sm font-semibold">
                                        {index + 1}
                                    </span>
                                    <Icon className="text-muted-foreground size-5" />
                                </div>
                                <h2 className="font-semibold">{title}</h2>
                                <p className="text-muted-foreground text-sm">{text}</p>
                            </CardContent>
                        </Card>
                    </li>
                ))}
            </ol>
        </PublicLayout>
    );
}

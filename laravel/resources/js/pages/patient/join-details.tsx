import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import PublicLayout from '@/layouts/public-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, LoaderCircle, MessageCircle, MessageSquareText } from 'lucide-react';
import { FormEventHandler } from 'react';

type JoinForm = {
    doctor_id: number;
    name: string;
    phone: string;
    channel: 'SMS' | 'WHATSAPP';
    website: string;
};

export default function JoinDetails({ doctor }: { doctor: { id: number; name: string; specialty: string | null; clinic_name: string } }) {
    const { data, setData, post, processing, errors } = useForm<JoinForm>({
        doctor_id: doctor.id,
        name: '',
        phone: '',
        channel: 'WHATSAPP',
        website: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post('/join');
    };

    return (
        <PublicLayout>
            <Head title="Your details" />
            <div className="mx-auto max-w-md">
                <Link href="/join" className="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-1 text-sm">
                    <ArrowLeft className="size-4" /> Choose a different doctor
                </Link>
                <h1 className="text-2xl font-semibold tracking-tight">Your details</h1>
                <p className="text-muted-foreground mt-1">
                    Token with <span className="text-foreground font-medium">{doctor.name}</span>
                    {doctor.specialty && ` · ${doctor.specialty}`} at {doctor.clinic_name}
                </p>

                <Card className="mt-6">
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-5" noValidate>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Your name</Label>
                                <Input id="name" autoComplete="name" autoFocus value={data.name} onChange={(e) => setData('name', e.target.value)} />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="phone">Mobile number</Label>
                                <div className="flex">
                                    <span className="bg-muted text-muted-foreground inline-flex items-center rounded-l-md border border-r-0 px-3 text-sm">+92</span>
                                    <Input
                                        id="phone"
                                        className="rounded-l-none"
                                        inputMode="tel"
                                        autoComplete="tel-national"
                                        placeholder="300 1234567"
                                        value={data.phone}
                                        onChange={(e) => setData('phone', e.target.value)}
                                    />
                                </div>
                                <InputError message={errors.phone} />
                            </div>

                            <div className="grid gap-2">
                                <Label>Send my updates by</Label>
                                <ToggleGroup
                                    type="single"
                                    variant="outline"
                                    className="w-full"
                                    value={data.channel}
                                    onValueChange={(value) => value && setData('channel', value as JoinForm['channel'])}
                                >
                                    <ToggleGroupItem value="WHATSAPP" className="flex-1 gap-2">
                                        <MessageCircle className="size-4" /> WhatsApp
                                    </ToggleGroupItem>
                                    <ToggleGroupItem value="SMS" className="flex-1 gap-2">
                                        <MessageSquareText className="size-4" /> SMS
                                    </ToggleGroupItem>
                                </ToggleGroup>
                                <InputError message={errors.channel} />
                            </div>

                            {/* Honeypot: hidden from people, filled in by bots. */}
                            <input
                                type="text"
                                name="website"
                                tabIndex={-1}
                                autoComplete="off"
                                aria-hidden="true"
                                className="hidden"
                                value={data.website}
                                onChange={(e) => setData('website', e.target.value)}
                            />

                            <Button type="submit" size="lg" disabled={processing}>
                                {processing && <LoaderCircle className="size-4 animate-spin" />}
                                Get my token
                            </Button>
                        </form>
                    </CardContent>
                </Card>
                <p className="text-muted-foreground mt-4 text-sm">We only use your number to send queue updates for this visit.</p>
            </div>
        </PublicLayout>
    );
}

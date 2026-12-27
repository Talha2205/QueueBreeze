import { ComingSoonBadge } from '@/components/coming-soon-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import AppLayout from '@/layouts/app-layout';
import { tr } from '@/lib/tr';
import { type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

type WalkInForm = {
    name: string;
    phone: string;
    channel: 'SMS' | 'WHATSAPP' | '';
    priority: boolean;
    priority_reason: string;
};

export default function WalkIn({ doctor, priority }: { doctor: { id: number; name: string; specialty: string | null }; priority: boolean }) {
    const { smsAvailable } = usePage<SharedData>().props;
    // While SMS is coming soon WhatsApp is the only choice, so pick it for staff.
    const { data, setData, post, processing, errors } = useForm<WalkInForm>({
        name: '',
        phone: '',
        channel: smsAvailable ? '' : 'WHATSAPP',
        priority,
        priority_reason: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(`/doctors/${doctor.id}/walk-in`);
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: doctor.name, href: `/doctors/${doctor.id}/queue` },
                { title: priority ? 'Priority patient' : 'Walk-in', href: '#' },
            ]}
        >
            <Head title={priority ? tr('Priority patient') : tr('Walk-in')} />
            <div className="p-4 sm:p-6 lg:p-8">
                <Card className="mx-auto max-w-lg">
                    <CardHeader>
                        <CardTitle>{priority ? tr('Add a priority patient') : tr('Add a walk-in')}</CardTitle>
                        <CardDescription>
                            {tr(
                                'For {0}. {1}',
                                doctor.name,
                                priority
                                    ? tr('They are placed ahead in line using your clinic’s priority rule.')
                                    : tr('They join the end of the line, already checked in.'),
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="name">{tr('Patient name')}</Label>
                                <Input id="name" autoFocus value={data.name} onChange={(e) => setData('name', e.target.value)} />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="phone">
                                    {tr('Mobile number')} <span className="text-muted-foreground font-normal">{tr('(optional, for updates)')}</span>
                                </Label>
                                <Input
                                    id="phone"
                                    inputMode="tel"
                                    placeholder="0300 1234567"
                                    value={data.phone}
                                    onChange={(e) => setData('phone', e.target.value)}
                                />
                                <InputError message={errors.phone} />
                            </div>
                            {data.phone.trim() !== '' && (
                                <div className="grid gap-2">
                                    <Label>{tr('Send updates by')}</Label>
                                    <ToggleGroup
                                        type="single"
                                        variant="outline"
                                        className="w-full"
                                        value={data.channel}
                                        onValueChange={(v) => setData('channel', (v || (smsAvailable ? '' : 'WHATSAPP')) as WalkInForm['channel'])}
                                    >
                                        <ToggleGroupItem value="WHATSAPP" className="flex-1">
                                            {tr('WhatsApp')}
                                        </ToggleGroupItem>
                                        <ToggleGroupItem value="SMS" className="flex-1 gap-2" disabled={!smsAvailable}>
                                            {tr('SMS')}
                                            {!smsAvailable && <ComingSoonBadge />}
                                        </ToggleGroupItem>
                                    </ToggleGroup>
                                    <InputError message={errors.channel} />
                                </div>
                            )}
                            {priority && (
                                <div className="grid gap-2">
                                    <Label htmlFor="priority_reason">
                                        {tr('Reason for priority')} <span className="text-muted-foreground font-normal">{tr('(staff only)')}</span>
                                    </Label>
                                    <Input
                                        id="priority_reason"
                                        placeholder={tr('e.g. Elderly patient, pregnancy, emergency')}
                                        value={data.priority_reason}
                                        onChange={(e) => setData('priority_reason', e.target.value)}
                                    />
                                    <InputError message={errors.priority_reason} />
                                </div>
                            )}
                            <Button type="submit" disabled={processing} className="justify-self-start">
                                {processing && <LoaderCircle className="size-4 animate-spin" />}
                                {tr('Issue token')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

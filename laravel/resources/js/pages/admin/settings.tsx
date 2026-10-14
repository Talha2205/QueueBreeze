import { CheckField } from '@/components/check-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, CircleAlert } from 'lucide-react';
import { FormEventHandler } from 'react';

type Option = { value: string; label: string };

interface ClinicSettings {
    name: string;
    address: string | null;
    phone: string | null;
    notify_threshold: number;
    priority_rule: string;
    priority_after_n: number;
    recall_placement: string;
    prefer_checked_in: boolean;
    wait_range_buffer_percent: number;
    notification_mode: 'log' | 'live';
}

interface Props {
    clinic: ClinicSettings;
    options: { priority_rules: Option[]; recall_placements: Option[]; notification_modes: Option[] };
    providers: { twilio: boolean; firebase: boolean };
}

function ChoiceField({ id, label, value, options, onChange, error }: { id: string; label: string; value: string; options: Option[]; onChange: (v: string) => void; error?: string }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger id={id}>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError message={error} />
        </div>
    );
}

function ProviderStatus({ label, ready }: { label: string; ready: boolean }) {
    return (
        <li className="flex items-center gap-2 text-sm">
            {ready ? <CheckCircle2 className="size-4 text-emerald-600" /> : <CircleAlert className="size-4 text-amber-600" />}
            <span className="font-medium">{label}</span>
            <span className="text-muted-foreground">{ready ? 'credentials found' : 'not configured in .env'}</span>
        </li>
    );
}

export default function Settings({ clinic, options, providers }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        ...clinic,
        address: clinic.address ?? '',
        phone: clinic.phone ?? '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put('/admin/settings', { preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Clinic settings', href: '/admin/settings' }]}>
            <Head title="Clinic settings" />
            <form onSubmit={submit} className="mx-auto grid w-full max-w-3xl gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Clinic</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2 sm:col-span-2">
                            <Label htmlFor="name">Clinic name</Label>
                            <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} />
                            <InputError message={errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="address">Address</Label>
                            <Input id="address" value={data.address} onChange={(e) => setData('address', e.target.value)} />
                            <InputError message={errors.address} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="phone">Phone</Label>
                            <Input id="phone" value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                            <InputError message={errors.phone} />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Queue rules</CardTitle>
                        <CardDescription>How priority, recalled and checked-in patients are placed in line.</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <ChoiceField
                            id="priority_rule"
                            label="Priority placement"
                            value={data.priority_rule}
                            options={options.priority_rules}
                            onChange={(v) => setData('priority_rule', v)}
                            error={errors.priority_rule}
                        />
                        <div className="grid gap-2">
                            <Label htmlFor="priority_after_n">N (for “after N waiting patients”)</Label>
                            <Input
                                id="priority_after_n"
                                type="number"
                                min={0}
                                max={50}
                                value={data.priority_after_n}
                                onChange={(e) => setData('priority_after_n', Number(e.target.value))}
                            />
                            <InputError message={errors.priority_after_n} />
                        </div>
                        <ChoiceField
                            id="recall_placement"
                            label="Recalled patients go to"
                            value={data.recall_placement}
                            options={options.recall_placements}
                            onChange={(v) => setData('recall_placement', v)}
                            error={errors.recall_placement}
                        />
                        <div className="grid gap-2">
                            <Label htmlFor="wait_range_buffer_percent">Wait-time range buffer (%)</Label>
                            <Input
                                id="wait_range_buffer_percent"
                                type="number"
                                min={0}
                                max={100}
                                value={data.wait_range_buffer_percent}
                                onChange={(e) => setData('wait_range_buffer_percent', Number(e.target.value))}
                            />
                            <InputError message={errors.wait_range_buffer_percent} />
                        </div>
                        <div className="sm:col-span-2">
                            <CheckField
                                id="prefer_checked_in"
                                label="Call checked-in patients before others"
                                hint="“Call next” skips ahead to the first patient who is already at the clinic."
                                checked={data.prefer_checked_in}
                                onChange={(v) => setData('prefer_checked_in', v)}
                            />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Notifications</CardTitle>
                        <CardDescription>SMS and WhatsApp go through Twilio; browser push goes through Firebase Cloud Messaging.</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <ChoiceField
                            id="notification_mode"
                            label="Delivery mode"
                            value={data.notification_mode}
                            options={options.notification_modes}
                            onChange={(v) => setData('notification_mode', v as ClinicSettings['notification_mode'])}
                            error={errors.notification_mode}
                        />
                        <div className="grid gap-2">
                            <Label htmlFor="notify_threshold">Send “approaching” when within this many places</Label>
                            <Input
                                id="notify_threshold"
                                type="number"
                                min={1}
                                max={20}
                                value={data.notify_threshold}
                                onChange={(e) => setData('notify_threshold', Number(e.target.value))}
                            />
                            <InputError message={errors.notify_threshold} />
                        </div>
                        <ul className="bg-muted/50 grid gap-1.5 rounded-lg p-3 sm:col-span-2">
                            <ProviderStatus label="Twilio (SMS + WhatsApp)" ready={providers.twilio} />
                            <ProviderStatus label="Firebase (push)" ready={providers.firebase} />
                            {data.notification_mode === 'log' && (
                                <li className="text-muted-foreground pt-1 text-xs">Log mode writes messages to the delivery history and app log without sending them.</li>
                            )}
                        </ul>
                    </CardContent>
                </Card>

                <Button type="submit" disabled={processing} className="justify-self-start">
                    Save settings
                </Button>
            </form>
        </AppLayout>
    );
}

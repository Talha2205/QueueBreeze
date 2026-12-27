import { CheckField } from '@/components/check-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { tr } from '@/lib/tr';
import { Head, Link, useForm } from '@inertiajs/react';
import { MessageSquareText } from 'lucide-react';
import { FormEventHandler } from 'react';

type Option = { value: string; label: string };

interface ClinicSettings {
    name: string;
    address: string | null;
    phone: string | null;
    priority_rule: string;
    priority_after_n: number;
    recall_placement: string;
    prefer_checked_in: boolean;
    wait_range_buffer_percent: number;
}

interface Props {
    clinic: ClinicSettings;
    options: { priority_rules: Option[]; recall_placements: Option[] };
}

function ChoiceField({
    id,
    label,
    value,
    options,
    onChange,
    error,
}: {
    id: string;
    label: string;
    value: string;
    options: Option[];
    onChange: (v: string) => void;
    error?: string;
}) {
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
                            {tr(option.label)}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError message={error} />
        </div>
    );
}

export default function Settings({ clinic, options }: Props) {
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
            <Head title={tr('Clinic settings')} />
            <form onSubmit={submit} className="mx-auto grid w-full max-w-3xl gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>{tr('Clinic')}</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2 sm:col-span-2">
                            <Label htmlFor="name">{tr('Clinic name')}</Label>
                            <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} />
                            <InputError message={errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="address">{tr('Address')}</Label>
                            <Input id="address" value={data.address} onChange={(e) => setData('address', e.target.value)} />
                            <InputError message={errors.address} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="phone">{tr('Phone')}</Label>
                            <Input id="phone" value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                            <InputError message={errors.phone} />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{tr('Queue rules')}</CardTitle>
                        <CardDescription>{tr('How priority, recalled and checked-in patients are placed in line.')}</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <ChoiceField
                            id="priority_rule"
                            label={tr('Priority placement')}
                            value={data.priority_rule}
                            options={options.priority_rules}
                            onChange={(v) => setData('priority_rule', v)}
                            error={errors.priority_rule}
                        />
                        <div className="grid gap-2">
                            <Label htmlFor="priority_after_n">{tr('N (for “after N waiting patients”)')}</Label>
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
                            label={tr('Recalled patients go to')}
                            value={data.recall_placement}
                            options={options.recall_placements}
                            onChange={(v) => setData('recall_placement', v)}
                            error={errors.recall_placement}
                        />
                        <div className="grid gap-2">
                            <Label htmlFor="wait_range_buffer_percent">{tr('Wait-time range buffer (%)')}</Label>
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
                                label={tr('Call checked-in patients before others')}
                                hint={tr('“Call next” skips ahead to the first patient who is already at the clinic.')}
                                checked={data.prefer_checked_in}
                                onChange={(v) => setData('prefer_checked_in', v)}
                            />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{tr('Patient messages')}</CardTitle>
                        <CardDescription>
                            {tr('Message wording, the “approaching” threshold, the SMS gateway phone and WhatsApp are set up on their own page.')}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Button variant="outline" asChild>
                            <Link href="/admin/notifications">
                                <MessageSquareText className="size-4" /> {tr('Open message settings')}
                            </Link>
                        </Button>
                    </CardContent>
                </Card>

                <Button type="submit" disabled={processing} className="justify-self-start">
                    {tr('Save settings')}
                </Button>
            </form>
        </AppLayout>
    );
}

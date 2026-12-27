import { CheckField } from '@/components/check-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { tr } from '@/lib/tr';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import { type AdminDoctor } from './index';

export default function DoctorForm({ doctor }: { doctor: AdminDoctor | null }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: doctor?.name ?? '',
        specialty: doctor?.specialty ?? '',
        token_prefix: doctor?.token_prefix ?? '',
        avg_consultation_minutes: doctor?.avg_consultation_minutes ?? 10,
        is_available_today: doctor?.is_available_today ?? true,
        is_active: doctor?.is_active ?? true,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (doctor) put(`/admin/doctors/${doctor.id}`);
        else post('/admin/doctors');
    };

    const title = doctor ? tr('Edit {0}', doctor.name) : tr('Add a doctor');

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Doctors', href: '/admin/doctors' },
                { title, href: '#' },
            ]}
        >
            <Head title={title} />
            <div className="p-4 sm:p-6 lg:p-8">
                <Card className="mx-auto max-w-xl">
                    <CardHeader>
                        <CardTitle>{title}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="name">{tr('Doctor name')}</Label>
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    placeholder={tr('Dr. Ayesha Khan')}
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="specialty">{tr('Specialty')}</Label>
                                <Input
                                    id="specialty"
                                    value={data.specialty}
                                    onChange={(e) => setData('specialty', e.target.value)}
                                    placeholder={tr('General Physician')}
                                />
                                <InputError message={errors.specialty} />
                            </div>
                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="token_prefix">{tr('Token prefix')}</Label>
                                    <Input
                                        id="token_prefix"
                                        maxLength={1}
                                        className="font-mono uppercase"
                                        value={data.token_prefix}
                                        onChange={(e) => setData('token_prefix', e.target.value.toUpperCase())}
                                        placeholder={tr('A')}
                                    />
                                    <InputError message={errors.token_prefix} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="avg_consultation_minutes">{tr('Avg. visit (minutes)')}</Label>
                                    <Input
                                        id="avg_consultation_minutes"
                                        type="number"
                                        min={1}
                                        max={240}
                                        value={data.avg_consultation_minutes}
                                        onChange={(e) => setData('avg_consultation_minutes', Number(e.target.value))}
                                    />
                                    <InputError message={errors.avg_consultation_minutes} />
                                </div>
                            </div>
                            <CheckField
                                id="is_available_today"
                                label={tr('Accepting online tokens today')}
                                checked={data.is_available_today}
                                onChange={(v) => setData('is_available_today', v)}
                            />
                            <CheckField
                                id="is_active"
                                label={tr('Active')}
                                hint={tr('Inactive doctors are hidden from patients and the dashboard.')}
                                checked={data.is_active}
                                onChange={(v) => setData('is_active', v)}
                            />
                            <div className="flex gap-2">
                                <Button type="submit" disabled={processing}>
                                    {tr('Save doctor')}
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href="/admin/doctors">{tr('Cancel')}</Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

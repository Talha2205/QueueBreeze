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
import { type StaffMember } from './index';

export default function StaffForm({ member }: { member: StaffMember | null }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: member?.name ?? '',
        email: member?.email ?? '',
        password: '',
        role: member?.role ?? 'receptionist',
        is_active: member?.is_active ?? true,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (member) put(`/admin/staff/${member.id}`);
        else post('/admin/staff');
    };

    const title = member ? tr('Edit {0}', member.name) : tr('Add a staff member');

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Staff', href: '/admin/staff' },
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
                                <Label htmlFor="name">{tr('Full name')}</Label>
                                <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">{tr('Login email')}</Label>
                                <Input id="email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password">{member ? tr('New password (leave empty to keep current)') : tr('Password')}</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    autoComplete="new-password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                />
                                <InputError message={errors.password} />
                            </div>
                            <CheckField
                                id="role"
                                label={tr('Clinic admin')}
                                hint={tr('Can manage doctors, staff, settings and reports.')}
                                checked={data.role === 'admin'}
                                onChange={(v) => setData('role', v ? 'admin' : 'receptionist')}
                            />
                            <CheckField
                                id="is_active"
                                label={tr('Active')}
                                hint={tr('Deactivated staff are signed out and cannot log in.')}
                                checked={data.is_active}
                                onChange={(v) => setData('is_active', v)}
                            />
                            <div className="flex gap-2">
                                <Button type="submit" disabled={processing}>
                                    {tr('Save')}
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href="/admin/staff">{tr('Cancel')}</Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

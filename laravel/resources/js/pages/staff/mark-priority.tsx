import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { tr } from '@/lib/tr';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

interface Props {
    entry: { id: number; token_number: string; patient_name: string; doctor_id: number; doctor_name: string };
}

export default function MarkPriority({ entry }: Props) {
    const { data, setData, post, processing, errors } = useForm({ priority_reason: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(`/entries/${entry.id}/priority`);
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: entry.doctor_name, href: `/doctors/${entry.doctor_id}/queue` },
                { title: tr('Priority for {0}', entry.token_number), href: '#' },
            ]}
        >
            <Head title={tr('Mark priority')} />
            <div className="p-4 sm:p-6 lg:p-8">
                <Card className="mx-auto max-w-lg">
                    <CardHeader>
                        <CardTitle>
                            {tr('Move')} <span className="font-mono">{entry.token_number}</span> {tr('up as priority')}
                        </CardTitle>
                        <CardDescription>{tr('{0} will be placed ahead using your clinic’s priority rule.', entry.patient_name)}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="priority_reason">{tr('Reason (staff only)')}</Label>
                                <Input
                                    id="priority_reason"
                                    autoFocus
                                    value={data.priority_reason}
                                    onChange={(e) => setData('priority_reason', e.target.value)}
                                />
                                <InputError message={errors.priority_reason} />
                            </div>
                            <div className="flex gap-2">
                                <Button type="submit" disabled={processing}>
                                    {tr('Mark as priority')}
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={`/doctors/${entry.doctor_id}/queue`}>{tr('Cancel')}</Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

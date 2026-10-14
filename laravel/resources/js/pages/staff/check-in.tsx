import { QueueStatusBadge } from '@/components/queue/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type QueueStatus } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, Info } from 'lucide-react';
import { FormEventHandler, useState } from 'react';

interface CheckInResult {
    id: number;
    token_number: string;
    patient_name: string;
    doctor_id: number;
    doctor_name: string;
    status: QueueStatus;
    checked_in: boolean;
    already_checked_in: boolean;
    position: number | null;
    ahead: number;
    wait_text: string;
}

export default function CheckIn({ token, result, error }: { token: string; result: CheckInResult | null; error: string | null }) {
    const [value, setValue] = useState(token);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (value.trim()) router.get('/check-in', { token: value.trim() });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Check-in', href: '/check-in' }]}>
            <Head title="Check-in" />
            <div className="mx-auto grid w-full max-w-lg gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Check a patient in</CardTitle>
                        <CardDescription>Type the token number, or scan the QR code on the patient's phone with any camera app.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="flex items-end gap-2">
                            <div className="grid flex-1 gap-2">
                                <Label htmlFor="token">Token number</Label>
                                <Input
                                    id="token"
                                    autoFocus
                                    placeholder="A012"
                                    className="font-mono uppercase"
                                    value={value}
                                    onChange={(e) => setValue(e.target.value.toUpperCase())}
                                />
                            </div>
                            <Button type="submit">Check in</Button>
                        </form>
                    </CardContent>
                </Card>

                {error && (
                    <div className="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                        <AlertCircle className="size-4 shrink-0" /> {error}
                    </div>
                )}

                {result && (
                    <Card>
                        <CardContent className="space-y-4">
                            <div
                                className={
                                    result.already_checked_in
                                        ? 'flex items-center gap-2 text-sky-700 dark:text-sky-300'
                                        : 'flex items-center gap-2 text-emerald-700 dark:text-emerald-400'
                                }
                            >
                                {result.already_checked_in ? <Info className="size-5" /> : <CheckCircle2 className="size-5" />}
                                <span className="font-medium">{result.already_checked_in ? 'Already checked in' : 'Checked in'}</span>
                            </div>
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="font-mono text-3xl font-bold">{result.token_number}</p>
                                    <p className="font-medium">{result.patient_name}</p>
                                    <p className="text-muted-foreground text-sm">{result.doctor_name}</p>
                                </div>
                                <QueueStatusBadge status={result.status} />
                            </div>
                            {result.position !== null && (
                                <p className="text-sm">
                                    Position {result.position} · {result.ahead} ahead · about {result.wait_text}
                                </p>
                            )}
                            <Button variant="outline" asChild>
                                <Link href={`/doctors/${result.doctor_id}/queue`}>Open {result.doctor_name}'s queue</Link>
                            </Button>
                        </CardContent>
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}

import { CheckField } from '@/components/check-field';
import InputError from '@/components/input-error';
import { SmsGatewayBadge } from '@/components/notifications/sms-gateway-badge';
import { TemplateEditor, type MessageTemplateRow } from '@/components/notifications/template-editor';
import { PageHeader } from '@/components/page-header';
import { PhoneInput } from '@/components/phone-input';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type SharedData, type SmsGatewayStatus } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { LoaderCircle, MessageCircle, Send } from 'lucide-react';
import { type FormEventHandler, type ReactNode } from 'react';

interface Props {
    clinic: { notify_threshold: number; whatsapp_desktop: boolean; notification_mode: 'log' | 'live' };
    templates: MessageTemplateRow[];
    placeholders: string[];
    sample: Record<string, string>;
    gateway: { driver: 'log' | 'android'; url: string | null; username: string | null; password_set: boolean; status: SmsGatewayStatus };
    firebase: boolean;
    notification_modes: { value: string; label: string }[];
}

export default function NotificationSettings({ clinic, templates, placeholders, sample, gateway, firebase, notification_modes }: Props) {
    const byType = templates.reduce<Record<string, MessageTemplateRow[]>>((groups, template) => {
        (groups[template.type] ??= []).push(template);
        return groups;
    }, {});

    return (
        <AppLayout breadcrumbs={[{ title: 'Patient messages', href: '/admin/notifications' }]}>
            <Head title="Patient messages" />
            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <PageHeader title="Patient messages" description="What patients are told as the queue moves, and how it reaches them." />

                <div className="grid items-start gap-6 lg:grid-cols-2">
                    <SettingsCard clinic={clinic} firebase={firebase} modes={notification_modes} />
                    <GatewayCard gateway={gateway} />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <MessageCircle className="text-success size-5" /> WhatsApp
                        </CardTitle>
                        <CardDescription>
                            WhatsApp messages are sent from the WhatsApp account logged in on this computer. Link the clinic's WhatsApp Business
                            number to WhatsApp Web/Desktop on the reception PC.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="text-muted-foreground text-sm">
                        Patients who chose WhatsApp appear in the dashboard's “WhatsApp to send” list. The receptionist presses{' '}
                        <span className="text-foreground font-medium">Send on WhatsApp</span>, WhatsApp opens with the message typed in, and they
                        press Send.
                    </CardContent>
                </Card>

                <section className="space-y-4">
                    <div>
                        <h2 className="text-lg font-semibold">Message templates</h2>
                        <p className="text-muted-foreground text-sm">
                            Click a placeholder to insert it. SMS longer than 160 characters (70 with Urdu) is sent as several messages.
                        </p>
                    </div>
                    {Object.entries(byType).map(([type, group]) => (
                        <Card key={type}>
                            <CardHeader className="pb-0">
                                <CardTitle className="text-base">{group[0].type_label}</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4 md:grid-cols-2">
                                {group.map((template) => (
                                    <TemplateEditor key={template.id} template={template} placeholders={placeholders} sample={sample} />
                                ))}
                            </CardContent>
                        </Card>
                    ))}
                </section>
            </div>
        </AppLayout>
    );
}

function SettingsCard({ clinic, firebase, modes }: { clinic: Props['clinic']; firebase: boolean; modes: Props['notification_modes'] }) {
    const { data, setData, put, processing, errors } = useForm(clinic);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('admin.notifications.update'), { preserveScroll: true });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>When and how</CardTitle>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="grid gap-4">
                    <div className="grid gap-2">
                        <Label htmlFor="notify_threshold">Send “turn approaching” when within this many places</Label>
                        <Input
                            id="notify_threshold"
                            type="number"
                            min={1}
                            max={20}
                            value={data.notify_threshold}
                            onChange={(e) => setData('notify_threshold', Number(e.target.value))}
                            className="w-28"
                        />
                        <InputError message={errors.notify_threshold} />
                    </div>
                    <CheckField
                        id="whatsapp_desktop"
                        label="Use WhatsApp Desktop app"
                        hint="Open links in the installed WhatsApp app (whatsapp://) instead of WhatsApp Web in the browser."
                        checked={data.whatsapp_desktop}
                        onChange={(value) => setData('whatsapp_desktop', value)}
                    />
                    <div className="grid gap-2">
                        <Label htmlFor="notification_mode">Browser push</Label>
                        <Select
                            value={data.notification_mode}
                            onValueChange={(value) => setData('notification_mode', value as Props['clinic']['notification_mode'])}
                        >
                            <SelectTrigger id="notification_mode">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {modes.map((mode) => (
                                    <SelectItem key={mode.value} value={mode.value}>
                                        {mode.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <p className="text-muted-foreground text-xs">Firebase credentials {firebase ? 'found' : 'not configured in .env'}.</p>
                        <InputError message={errors.notification_mode} />
                    </div>
                    <Button type="submit" disabled={processing} className="justify-self-start">
                        Save settings
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

function GatewayCard({ gateway }: { gateway: Props['gateway'] }) {
    const { auth } = usePage<SharedData>().props;
    const { setData, post, processing, errors } = useForm({ phone: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('admin.notifications.test-sms'), { preserveScroll: true });
    };

    return (
        <Card>
            <CardHeader>
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <CardTitle>SMS gateway phone</CardTitle>
                    <SmsGatewayBadge status={gateway.status} />
                </div>
                <CardDescription>
                    An Android phone running “SMS Gateway for Android” sends SMS from its own SIM. These values come from the server's .env file.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-5">
                <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm">
                    <Row label="SMS_DRIVER">{gateway.driver}</Row>
                    <Row label="ANDROID_SMS_URL">{gateway.url || <Missing />}</Row>
                    <Row label="ANDROID_SMS_USERNAME">{gateway.username || <Missing />}</Row>
                    <Row label="ANDROID_SMS_PASSWORD">{gateway.password_set ? '••••••••' : <Missing />}</Row>
                </dl>
                <form onSubmit={submit} className="grid gap-2 border-t pt-4">
                    <Label htmlFor="test_phone">Send test SMS</Label>
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <div className="flex-1">
                            <PhoneInput
                                id="test_phone"
                                defaultCountry={auth.clinic?.country}
                                onChange={(phone) => setData('phone', phone)}
                                aria-invalid={!!errors.phone}
                            />
                        </div>
                        <Button type="submit" variant="outline" disabled={processing}>
                            {processing ? <LoaderCircle className="size-4 animate-spin" /> : <Send className="size-4" />}
                            Send test SMS
                        </Button>
                    </div>
                    <InputError message={errors.phone} />
                </form>
            </CardContent>
        </Card>
    );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <>
            <dt className="text-muted-foreground font-mono text-xs leading-5">{label}</dt>
            <dd className="truncate font-mono text-xs leading-5">{children}</dd>
        </>
    );
}

function Missing() {
    return <span className="text-destructive">not set</span>;
}

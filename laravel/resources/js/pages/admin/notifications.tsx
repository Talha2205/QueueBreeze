import { CheckField } from '@/components/check-field';
import { ComingSoonBadge } from '@/components/coming-soon-badge';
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
import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { type SharedData, type SmsGatewayStatus } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { BellRing, ChevronDown, LoaderCircle, MessageCircle, MessageSquareText, Send } from 'lucide-react';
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
    // Only channels that are actually set up are shown. WhatsApp needs no server setup.
    const smsOn = gateway.driver === 'android';
    const pushOn = firebase;

    const visible = templates.filter((template) => template.channel !== 'SMS' || smsOn);
    const byType = visible.reduce<Record<string, MessageTemplateRow[]>>((groups, template) => {
        (groups[template.type] ??= []).push(template);
        return groups;
    }, {});

    return (
        <AppLayout breadcrumbs={[{ title: 'Patient messages', href: '/admin/notifications' }]}>
            <Head title={tr('Patient messages')} />
            <div className="mx-auto flex w-full max-w-5xl flex-col gap-8 p-4 sm:p-6 lg:p-8">
                <PageHeader
                    title={tr('Patient messages')}
                    description={tr('Choose when patients are told about their turn, and what the message says.')}
                />

                <section aria-label={tr('Active channels')} className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <ChannelTile icon={MessageCircle} name="WhatsApp" hint={tr('Sent from the reception computer')} tone="success" />
                    {smsOn ? (
                        <ChannelTile icon={MessageSquareText} name="SMS" hint={tr("Sent from the clinic's Android phone")} tone="primary">
                            <SmsGatewayBadge status={gateway.status} compact />
                        </ChannelTile>
                    ) : (
                        <ChannelTile icon={MessageSquareText} name="SMS" hint={tr('Automatic text messages')} tone="primary">
                            <ComingSoonBadge />
                        </ChannelTile>
                    )}
                    {pushOn && <ChannelTile icon={BellRing} name="Browser alerts" hint={tr("Pop-ups on the patient's phone")} tone="token" />}
                </section>

                <div className={cn('grid grid-cols-1 items-start gap-6', smsOn && 'lg:grid-cols-2')}>
                    <SettingsCard clinic={clinic} showPush={pushOn} modes={notification_modes} />
                    {smsOn && <SmsCard gateway={gateway} />}
                </div>

                <section className="space-y-4">
                    <div>
                        <h2 className="text-xl font-semibold">{tr('What patients receive')}</h2>
                        <p className="text-muted-foreground text-sm">
                            {tr('Tap a message to edit it. Tap a tag like')}{' '}
                            <span className="text-foreground font-mono font-medium">{tr('{token}')}</span>{' '}
                            {tr(
                                "to drop in the patient's name, token or wait time. Only “Turn approaching” is sent to phones, once per visit. The rest shows on the patient's token page, and staff can send any of them by hand.",
                            )}
                        </p>
                    </div>

                    <div className="space-y-3">
                        {Object.entries(byType).map(([type, group], index) => (
                            <details key={type} open={index === 0} className="group bg-card rounded-xl border shadow-xs">
                                <summary className="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 [&::-webkit-details-marker]:hidden">
                                    <span className="font-medium">{tr(group[0].type_label)}</span>
                                    <span className="text-muted-foreground flex items-center gap-3 text-xs">
                                        {group.some((template) => !template.is_active) && <span>{tr('Some messages are off')}</span>}
                                        <ChevronDown className="size-4 transition-transform group-open:rotate-180" />
                                    </span>
                                </summary>
                                <div className={cn('grid grid-cols-1 gap-4 border-t p-4 sm:p-5', group.length > 1 && 'lg:grid-cols-2')}>
                                    {group.map((template) => (
                                        <TemplateEditor key={template.id} template={template} placeholders={placeholders} sample={sample} />
                                    ))}
                                </div>
                            </details>
                        ))}
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}

const TONES = {
    success: 'bg-success-soft text-success',
    primary: 'bg-accent text-accent-foreground',
    token: 'bg-secondary text-secondary-foreground',
} as const;

function ChannelTile({
    icon: Icon,
    name,
    hint,
    tone,
    children,
}: {
    icon: typeof BellRing;
    name: string;
    hint: string;
    tone: keyof typeof TONES;
    children?: ReactNode;
}) {
    return (
        <div className="bg-card flex items-center gap-3 rounded-xl border p-4 shadow-xs">
            <span className={cn('flex size-10 shrink-0 items-center justify-center rounded-lg', TONES[tone])}>
                <Icon className="size-5" />
            </span>
            <div className="min-w-0 flex-1">
                <p className="font-medium">{tr(name)}</p>
                <p className="text-muted-foreground truncate text-xs">{hint}</p>
            </div>
            {children ?? <span className="bg-success-soft text-success rounded-full px-2.5 py-1 text-xs font-medium">{tr('On')}</span>}
        </div>
    );
}

function SettingsCard({ clinic, showPush, modes }: { clinic: Props['clinic']; showPush: boolean; modes: Props['notification_modes'] }) {
    const { data, setData, put, processing, errors } = useForm(clinic);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('admin.notifications.update'), { preserveScroll: true });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>{tr('Timing and options')}</CardTitle>
                <CardDescription>{tr('These apply to every doctor in your clinic.')}</CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="notify_threshold">{tr('Tell a patient their turn is near when they are this many places away')}</Label>
                        <Input
                            id="notify_threshold"
                            type="number"
                            min={1}
                            max={20}
                            value={data.notify_threshold}
                            onChange={(e) => setData('notify_threshold', Number(e.target.value))}
                            className="w-24"
                        />
                        <InputError message={errors.notify_threshold} />
                    </div>

                    <CheckField
                        id="whatsapp_desktop"
                        label={tr('Open the WhatsApp app instead of WhatsApp Web')}
                        hint={tr('Turn this on if reception uses the WhatsApp desktop app.')}
                        checked={data.whatsapp_desktop}
                        onChange={(value) => setData('whatsapp_desktop', value)}
                    />

                    {showPush && (
                        <div className="grid gap-2">
                            <Label htmlFor="notification_mode">{tr('Browser alerts')}</Label>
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
                                            {tr(mode.label)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.notification_mode} />
                        </div>
                    )}

                    <Button type="submit" disabled={processing} className="justify-self-start">
                        {tr('Save')}
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

function SmsCard({ gateway }: { gateway: Props['gateway'] }) {
    const { auth } = usePage<SharedData>().props;
    const { setData, post, processing, errors } = useForm({ phone: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('admin.notifications.test-sms'), { preserveScroll: true });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>{tr('Check the SMS phone')}</CardTitle>
                <CardDescription>{tr("Send yourself a test message to make sure the clinic's Android phone is working.")}</CardDescription>
            </CardHeader>
            <CardContent className="grid gap-5">
                <form onSubmit={submit} className="grid gap-2">
                    <Label htmlFor="test_phone">{tr('Your mobile number')}</Label>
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
                            {tr('Send test')}
                        </Button>
                    </div>
                    <InputError message={errors.phone} />
                </form>

                <details className="text-sm">
                    <summary className="text-muted-foreground hover:text-foreground cursor-pointer">{tr('Connection details')}</summary>
                    <dl className="mt-3 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5">
                        <Row label={tr('Address')}>{gateway.url || <Missing />}</Row>
                        <Row label={tr('Username')}>{gateway.username || <Missing />}</Row>
                        <Row label={tr('Password')}>{gateway.password_set ? '••••••••' : <Missing />}</Row>
                    </dl>
                </details>
            </CardContent>
        </Card>
    );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <>
            <dt className="text-muted-foreground text-xs leading-5">{label}</dt>
            <dd className="truncate font-mono text-xs leading-5">{children}</dd>
        </>
    );
}

function Missing() {
    return <span className="text-destructive">{tr('not set')}</span>;
}

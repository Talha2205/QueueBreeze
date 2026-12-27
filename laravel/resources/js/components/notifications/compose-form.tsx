import { ComingSoonBadge } from '@/components/coming-soon-badge';
import InputError from '@/components/input-error';
import { channelIcon, channelLabel } from '@/components/notifications/channel-badge';
import { PhoneInput } from '@/components/phone-input';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { tr } from '@/lib/tr';
import { isBlankTab, WHATSAPP_TARGET } from '@/lib/whatsapp';
import { xsrfToken } from '@/lib/xsrf';
import { type NotificationChannel, type SharedData } from '@/types';
import { router, useForm, usePage } from '@inertiajs/react';
import { ListOrdered, LoaderCircle, MessageCircle, Phone, Send } from 'lucide-react';
import { FormEventHandler, useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';

export interface ComposePatient {
    id: number;
    token_number: string;
    patient_name: string;
    doctor_name: string;
    channel: NotificationChannel | null;
    has_phone: boolean;
    has_push: boolean;
}

interface TemplateMessage {
    type: string;
    label: string;
    body: string;
}

/** Shown in the template picker for writing a message from scratch. */
const OWN_MESSAGE = 'OWN';

type ComposeForm = {
    recipient_type: 'entry' | 'phone';
    queue_entry_id: string;
    phone: string;
    channel: NotificationChannel;
    body: string;
};

const MAX_LENGTH = 480;

/** One half of the recipient switch: a white "selected" tab on a muted track. */
const SEGMENT =
    'h-9 flex-1 rounded-md border-transparent hover:bg-transparent hover:text-foreground data-[state=on]:bg-card data-[state=on]:text-foreground data-[state=on]:shadow-sm';

export function ComposeForm({ patients }: { patients: ComposePatient[] }) {
    const { auth, smsAvailable } = usePage<SharedData>().props;
    const textDefault: NotificationChannel = smsAvailable ? 'SMS' : 'WHATSAPP';
    const [openingWhatsApp, setOpeningWhatsApp] = useState(false);
    const { data, setData, post, processing, errors, setError, reset, clearErrors } = useForm<ComposeForm>({
        recipient_type: patients.length > 0 ? 'entry' : 'phone',
        queue_entry_id: '',
        phone: '',
        channel: textDefault,
        body: '',
    });

    const patient = patients.find((p) => String(p.id) === data.queue_entry_id);

    // Messages for a queued patient start from the clinic's template (token, wait, QR-code link), filled in for them.
    const [templates, setTemplates] = useState<TemplateMessage[]>([]);
    const [templateType, setTemplateType] = useState('JOINED');
    const filledBody = useRef('');
    const latest = useRef({ body: data.body, templateType });
    latest.current = { body: data.body, templateType };

    const applyTemplate = (message: TemplateMessage | undefined) => {
        setTemplateType(message?.type ?? OWN_MESSAGE);
        filledBody.current = message?.body ?? '';
        setData('body', message?.body ?? '');
    };

    useEffect(() => {
        if (data.recipient_type !== 'entry' || data.queue_entry_id === '') {
            setTemplates([]);
            return;
        }

        const request = new AbortController();
        fetch(`/entries/${data.queue_entry_id}/messages?channel=${data.channel}`, { headers: { Accept: 'application/json' }, signal: request.signal })
            .then((response) => (response.ok ? response.json() : Promise.reject(response)))
            .then(({ messages }: { messages: TemplateMessage[] }) => {
                setTemplates(messages);
                // Never overwrite something staff typed themselves.
                const { body, templateType: current } = latest.current;
                if (current !== OWN_MESSAGE && (body === '' || body === filledBody.current)) {
                    applyTemplate(messages.find((message) => message.type === current) ?? messages[0]);
                }
            })
            .catch(() => setTemplates([]));

        return () => request.abort();
        // eslint-disable-next-line react-hooks/exhaustive-deps -- refetch only when the patient or channel changes
    }, [data.recipient_type, data.queue_entry_id, data.channel]);

    const chooseTemplate = (type: string) => {
        if (type === OWN_MESSAGE) {
            setTemplateType(OWN_MESSAGE);
            if (data.body === filledBody.current) setData('body', '');
            return;
        }
        applyTemplate(templates.find((message) => message.type === type));
    };
    const textAvailable = data.recipient_type === 'phone' || !patient || patient.has_phone;

    const choosePatient = (id: string) => {
        const chosen = patients.find((p) => String(p.id) === id);
        setData((current) => ({
            ...current,
            queue_entry_id: id,
            channel: chosen?.channel === 'WHATSAPP' ? 'WHATSAPP' : textDefault,
        }));
        clearErrors('queue_entry_id', 'channel');
    };

    const chooseRecipientType = (value: string) => {
        if (value !== 'entry' && value !== 'phone') return;
        // The phone field starts empty each time it is shown, so the number we hold must too.
        setData((current) => ({
            ...current,
            recipient_type: value,
            phone: value === 'phone' ? '' : current.phone,
        }));
        clearErrors();
    };

    /**
     * One click: WhatsApp opens with the message typed in, from the clinic's own account, and staff press Send.
     * The tab is opened before the request so the browser treats it as the click's own window, not a pop-up.
     */
    const sendOnWhatsApp = async () => {
        const desktopApp = !!auth.clinic?.whatsapp_desktop;
        const tab = desktopApp ? null : window.open('', WHATSAPP_TARGET);
        setOpeningWhatsApp(true);
        clearErrors();

        try {
            const response = await fetch(route('notifications.store'), {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
                body: JSON.stringify(data),
            });

            if (response.status === 422) {
                if (isBlankTab(tab)) tab?.close();
                const { errors: invalid } = await response.json();
                for (const [field, messages] of Object.entries(invalid as Record<string, string[]>)) {
                    setError(field as keyof ComposeForm, messages[0]);
                }
                return;
            }
            if (!response.ok) throw new Error(String(response.status));

            const { url } = await response.json();
            if (tab) {
                tab.location.href = url;
                tab.focus();
            } else {
                window.location.href = url;
            }
            reset('body');
            toast.success(tr('WhatsApp opened with your message. Press Send there.'));
            router.reload({ only: ['logs'] });
        } catch {
            if (isBlankTab(tab)) tab?.close();
            toast.error(tr('Could not prepare the WhatsApp message. Please try again.'));
        } finally {
            setOpeningWhatsApp(false);
        }
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (data.channel === 'WHATSAPP') {
            void sendOnWhatsApp();
            return;
        }
        post(route('notifications.store'), { preserveScroll: true, onSuccess: () => reset('body') });
    };

    return (
        <Card>
            <CardHeader className="border-b pb-5">
                <CardTitle>{tr('Send a message')}</CardTitle>
                <CardDescription>{tr("Reach a patient in today's queue, or any mobile number, by SMS or WhatsApp.")}</CardDescription>
            </CardHeader>
            <CardContent className="pt-6">
                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label>{tr('Recipient')}</Label>
                        <ToggleGroup
                            type="single"
                            variant="outline"
                            value={data.recipient_type}
                            onValueChange={chooseRecipientType}
                            className="bg-muted/60 w-full rounded-lg p-1"
                        >
                            <ToggleGroupItem value="entry" className={SEGMENT} disabled={patients.length === 0}>
                                <ListOrdered />
                                {tr('Patient in queue')}
                            </ToggleGroupItem>
                            <ToggleGroupItem value="phone" className={SEGMENT}>
                                <Phone />
                                {tr('Phone number')}
                            </ToggleGroupItem>
                        </ToggleGroup>
                    </div>

                    {data.recipient_type === 'entry' ? (
                        <div className="grid gap-2">
                            <Label htmlFor="queue_entry_id">{tr('Patient')}</Label>
                            <Select value={data.queue_entry_id} onValueChange={choosePatient}>
                                <SelectTrigger id="queue_entry_id">
                                    <SelectValue placeholder={tr("Choose a patient from today's queue")} />
                                </SelectTrigger>
                                <SelectContent>
                                    {patients.map((p) => (
                                        <SelectItem key={p.id} value={String(p.id)}>
                                            <span className="font-display font-bold tabular-nums">{p.token_number}</span> {p.patient_name}
                                            <span className="text-muted-foreground"> — {p.doctor_name}</span>
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.queue_entry_id} />
                        </div>
                    ) : (
                        <div className="grid gap-2">
                            <Label htmlFor="phone">{tr('Mobile number')}</Label>
                            <PhoneInput
                                id="phone"
                                defaultCountry={auth.clinic?.country}
                                onChange={(phone) => setData('phone', phone)}
                                aria-invalid={!!errors.phone}
                            />
                            <InputError message={errors.phone} />
                        </div>
                    )}

                    <div className="grid gap-2">
                        <Label>{tr('Channel')}</Label>
                        <ToggleGroup
                            type="single"
                            variant="outline"
                            value={data.channel}
                            onValueChange={(value) => value && setData('channel', value as NotificationChannel)}
                            className="grid w-full grid-cols-2 gap-2"
                        >
                            {(['SMS', 'WHATSAPP'] as NotificationChannel[]).map((channel) => {
                                const Icon = channelIcon(channel);
                                return (
                                    <ToggleGroupItem
                                        key={channel}
                                        value={channel}
                                        className="data-[state=on]:border-primary data-[state=on]:ring-primary h-11 rounded-lg data-[state=on]:ring-1"
                                        disabled={!textAvailable || (channel === 'SMS' && !smsAvailable)}
                                    >
                                        <Icon />
                                        {channelLabel(channel)}
                                        {channel === 'SMS' && !smsAvailable && <ComingSoonBadge />}
                                    </ToggleGroupItem>
                                );
                            })}
                        </ToggleGroup>
                        <InputError message={errors.channel} />
                    </div>

                    {templates.length > 0 && (
                        <div className="grid gap-2">
                            <Label htmlFor="template">{tr('Template')}</Label>
                            <Select value={templateType} onValueChange={chooseTemplate}>
                                <SelectTrigger id="template">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {templates.map((message) => (
                                        <SelectItem key={message.type} value={message.type}>
                                            {message.type === 'JOINED' ? tr('Token details & QR code') : tr(message.label)}
                                        </SelectItem>
                                    ))}
                                    <SelectItem value={OWN_MESSAGE}>{tr('Write my own message')}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    )}

                    <div className="grid gap-2">
                        <div className="flex items-baseline justify-between">
                            <Label htmlFor="body">{tr('Message')}</Label>
                            <span className={`text-xs tabular-nums ${data.body.length > MAX_LENGTH ? 'text-destructive' : 'text-muted-foreground'}`}>
                                {data.body.length}/{MAX_LENGTH}
                            </span>
                        </div>
                        <Textarea
                            id="body"
                            rows={5}
                            className="resize-y"
                            placeholder={tr('e.g. Dr. Ayesha is running 15 minutes late. Thank you for your patience.')}
                            value={data.body}
                            onChange={(e) => setData('body', e.target.value)}
                        />
                        <InputError message={errors.body} />
                    </div>

                    <div className="flex justify-end border-t pt-5">
                        {data.channel === 'WHATSAPP' ? (
                            <Button
                                type="submit"
                                disabled={openingWhatsApp}
                                className="bg-success hover:bg-success/90 text-success-foreground w-full sm:w-auto"
                            >
                                {openingWhatsApp ? <LoaderCircle className="size-4 animate-spin" /> : <MessageCircle className="size-4" />}
                                {tr('Send on WhatsApp')}
                            </Button>
                        ) : (
                            <Button type="submit" disabled={processing} className="w-full sm:w-auto">
                                {processing ? <LoaderCircle className="size-4 animate-spin" /> : <Send className="size-4" />}
                                {tr('Send {0}', channelLabel(data.channel))}
                            </Button>
                        )}
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}

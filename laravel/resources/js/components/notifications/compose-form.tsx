import InputError from '@/components/input-error';
import { channelIcon, channelLabel } from '@/components/notifications/channel-badge';
import { WhatsAppButton } from '@/components/notifications/whatsapp-button';
import { PhoneInput } from '@/components/phone-input';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { type NotificationChannel, type SharedData } from '@/types';
import { useForm, usePage } from '@inertiajs/react';
import { ListOrdered, LoaderCircle, Phone, Send } from 'lucide-react';
import { FormEventHandler } from 'react';

export interface ComposePatient {
    id: number;
    token_number: string;
    patient_name: string;
    doctor_name: string;
    channel: NotificationChannel | null;
    has_phone: boolean;
    has_push: boolean;
}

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
    const { auth, flash } = usePage<SharedData>().props;
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm<ComposeForm>({
        recipient_type: patients.length > 0 ? 'entry' : 'phone',
        queue_entry_id: '',
        phone: '',
        channel: 'SMS',
        body: '',
    });

    const patient = patients.find((p) => String(p.id) === data.queue_entry_id);
    const pushAvailable = data.recipient_type === 'entry' && !!patient?.has_push;
    const textAvailable = data.recipient_type === 'phone' || !patient || patient.has_phone;

    const choosePatient = (id: string) => {
        const chosen = patients.find((p) => String(p.id) === id);
        setData((current) => ({
            ...current,
            queue_entry_id: id,
            channel: chosen?.has_phone ? (chosen.channel ?? 'SMS') : chosen?.has_push ? 'PUSH' : current.channel,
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
            channel: value === 'phone' && current.channel === 'PUSH' ? 'SMS' : current.channel,
        }));
        clearErrors();
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('notifications.store'), { preserveScroll: true, onSuccess: () => reset('body') });
    };

    return (
        <Card>
            <CardHeader className="border-b pb-5">
                <CardTitle>Send a message</CardTitle>
                <CardDescription>Reach a patient in today's queue, or any mobile number, by SMS, WhatsApp or push.</CardDescription>
            </CardHeader>
            <CardContent className="pt-6">
                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label>Recipient</Label>
                        <ToggleGroup
                            type="single"
                            variant="outline"
                            value={data.recipient_type}
                            onValueChange={chooseRecipientType}
                            className="bg-muted/60 w-full rounded-lg p-1"
                        >
                            <ToggleGroupItem value="entry" className={SEGMENT} disabled={patients.length === 0}>
                                <ListOrdered />
                                Patient in queue
                            </ToggleGroupItem>
                            <ToggleGroupItem value="phone" className={SEGMENT}>
                                <Phone />
                                Phone number
                            </ToggleGroupItem>
                        </ToggleGroup>
                    </div>

                    {data.recipient_type === 'entry' ? (
                        <div className="grid gap-2">
                            <Label htmlFor="queue_entry_id">Patient</Label>
                            <Select value={data.queue_entry_id} onValueChange={choosePatient}>
                                <SelectTrigger id="queue_entry_id">
                                    <SelectValue placeholder="Choose a patient from today's queue" />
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
                            <Label htmlFor="phone">Mobile number</Label>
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
                        <Label>Channel</Label>
                        <ToggleGroup
                            type="single"
                            variant="outline"
                            value={data.channel}
                            onValueChange={(value) => value && setData('channel', value as NotificationChannel)}
                            className="grid w-full grid-cols-3 gap-2"
                        >
                            {(['SMS', 'WHATSAPP', 'PUSH'] as NotificationChannel[]).map((channel) => {
                                const Icon = channelIcon(channel);
                                return (
                                    <ToggleGroupItem
                                        key={channel}
                                        value={channel}
                                        className="data-[state=on]:border-primary data-[state=on]:ring-primary h-11 rounded-lg data-[state=on]:ring-1"
                                        disabled={channel === 'PUSH' ? !pushAvailable : !textAvailable}
                                        title={
                                            channel === 'PUSH' && !pushAvailable
                                                ? 'Only for patients who enabled push on their token page'
                                                : undefined
                                        }
                                    >
                                        <Icon />
                                        {channelLabel(channel)}
                                    </ToggleGroupItem>
                                );
                            })}
                        </ToggleGroup>
                        <InputError message={errors.channel} />
                    </div>

                    <div className="grid gap-2">
                        <div className="flex items-baseline justify-between">
                            <Label htmlFor="body">Message</Label>
                            <span className={`text-xs tabular-nums ${data.body.length > MAX_LENGTH ? 'text-destructive' : 'text-muted-foreground'}`}>
                                {data.body.length}/{MAX_LENGTH}
                            </span>
                        </div>
                        <Textarea
                            id="body"
                            rows={5}
                            className="resize-y"
                            placeholder="e.g. Dr. Ayesha is running 15 minutes late. Thank you for your patience."
                            value={data.body}
                            onChange={(e) => setData('body', e.target.value)}
                        />
                        <InputError message={errors.body} />
                    </div>

                    {flash.whatsapp && (
                        <div className="border-success/30 bg-success-soft flex flex-col gap-3 rounded-lg border p-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-success font-medium">WhatsApp message ready. Open it and press Send.</p>
                            <WhatsAppButton href={flash.whatsapp} size="sm">
                                Open WhatsApp
                            </WhatsAppButton>
                        </div>
                    )}

                    <div className="flex justify-end border-t pt-5">
                        <Button type="submit" disabled={processing} className="w-full sm:w-auto">
                            {processing ? <LoaderCircle className="size-4 animate-spin" /> : <Send className="size-4" />}
                            {data.channel === 'WHATSAPP' ? 'Prepare WhatsApp message' : `Send ${channelLabel(data.channel)}`}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}

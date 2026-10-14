import InputError from '@/components/input-error';
import { channelLabel } from '@/components/notifications/channel-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { type NotificationChannel } from '@/types';
import { useForm } from '@inertiajs/react';
import { LoaderCircle, Send } from 'lucide-react';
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

export function ComposeForm({ patients }: { patients: ComposePatient[] }) {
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
        setData((current) => ({ ...current, recipient_type: value, channel: value === 'phone' && current.channel === 'PUSH' ? 'SMS' : current.channel }));
        clearErrors();
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('notifications.store'), { preserveScroll: true, onSuccess: () => reset('body') });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>Send a message</CardTitle>
                <CardDescription>Reach a patient in today's queue, or any mobile number, by SMS, WhatsApp or push.</CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label>Recipient</Label>
                        <ToggleGroup type="single" variant="outline" value={data.recipient_type} onValueChange={chooseRecipientType} className="w-full">
                            <ToggleGroupItem value="entry" className="flex-1" disabled={patients.length === 0}>
                                Patient in queue
                            </ToggleGroupItem>
                            <ToggleGroupItem value="phone" className="flex-1">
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
                                            <span className="font-mono font-semibold">{p.token_number}</span> · {p.patient_name}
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
                            <Input
                                id="phone"
                                inputMode="tel"
                                autoComplete="tel"
                                placeholder="0300 1234567"
                                value={data.phone}
                                onChange={(e) => setData('phone', e.target.value)}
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
                            className="w-full"
                        >
                            {(['SMS', 'WHATSAPP', 'PUSH'] as NotificationChannel[]).map((channel) => (
                                <ToggleGroupItem
                                    key={channel}
                                    value={channel}
                                    className="flex-1"
                                    disabled={channel === 'PUSH' ? !pushAvailable : !textAvailable}
                                    title={channel === 'PUSH' && !pushAvailable ? 'Only for patients who enabled push on their token page' : undefined}
                                >
                                    {channelLabel(channel)}
                                </ToggleGroupItem>
                            ))}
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
                            rows={4}
                            placeholder="e.g. Dr. Ayesha is running 15 minutes late. Thank you for your patience."
                            value={data.body}
                            onChange={(e) => setData('body', e.target.value)}
                        />
                        <InputError message={errors.body} />
                    </div>

                    <Button type="submit" disabled={processing} className="justify-self-start">
                        {processing ? <LoaderCircle className="size-4 animate-spin" /> : <Send className="size-4" />}
                        Send {channelLabel(data.channel)}
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

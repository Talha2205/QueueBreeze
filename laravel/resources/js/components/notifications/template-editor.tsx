import InputError from '@/components/input-error';
import { channelIcon, channelLabel } from '@/components/notifications/channel-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { smsLength } from '@/lib/sms';
import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { type NotificationChannel, type NotificationType } from '@/types';
import { router, useForm } from '@inertiajs/react';
import { RotateCcw, Save } from 'lucide-react';
import { useRef, type FormEventHandler } from 'react';

export interface MessageTemplateRow {
    id: number;
    type: NotificationType;
    type_label: string;
    channel: Extract<NotificationChannel, 'SMS' | 'WHATSAPP'>;
    body: string;
    is_active: boolean;
    default_body: string;
}

interface TemplateEditorProps {
    template: MessageTemplateRow;
    placeholders: string[];
    /** Placeholder => sample text, for the live preview. */
    sample: Record<string, string>;
}

const fill = (body: string, values: Record<string, string>) =>
    Object.entries(values).reduce((text, [key, value]) => text.split(key).join(value), body);

/** Only "Turn approaching" goes to phones by itself. The others feed browser alerts (SMS wording) and the staff WhatsApp menu. */
const switchLabel = ({ type, channel }: MessageTemplateRow) =>
    type === 'APPROACHING' ? 'Send automatically' : channel === 'SMS' ? 'Use for browser alerts' : 'Offer in the WhatsApp menu';

export function TemplateEditor({ template, placeholders, sample }: TemplateEditorProps) {
    const { data, setData, put, processing, errors, isDirty } = useForm({ body: template.body, is_active: template.is_active });
    const textarea = useRef<HTMLTextAreaElement>(null);
    const Icon = channelIcon(template.channel);
    const id = `template-${template.id}`;

    const preview = fill(data.body, sample);
    const sms = smsLength(preview);
    const tooLong = template.channel === 'SMS' && sms.length > sms.limit;

    const insert = (placeholder: string) => {
        const field = textarea.current;
        const start = field?.selectionStart ?? data.body.length;
        const end = field?.selectionEnd ?? data.body.length;
        setData('body', data.body.slice(0, start) + placeholder + data.body.slice(end));
        requestAnimationFrame(() => {
            field?.focus();
            field?.setSelectionRange(start + placeholder.length, start + placeholder.length);
        });
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('admin.notifications.template', template.id), { preserveScroll: true });
    };

    const reset = () => {
        if (!confirm(tr('Reset the {0} {1} message to the default wording?', tr(template.type_label), channelLabel(template.channel)))) return;
        router.post(
            route('admin.notifications.template.reset', template.id),
            {},
            { preserveScroll: true, onSuccess: () => setData({ body: template.default_body, is_active: true }) },
        );
    };

    return (
        <form onSubmit={submit} className={cn('grid min-w-0 gap-3 rounded-lg border p-4', !data.is_active && 'bg-muted/40')}>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <Label htmlFor={id} className="flex items-center gap-1.5">
                    <Icon className="size-4" /> {channelLabel(template.channel)}
                </Label>
                <label className="flex items-center gap-2 text-sm">
                    <Checkbox checked={data.is_active} onCheckedChange={(value) => setData('is_active', value === true)} />
                    {tr(switchLabel(template))}
                </label>
            </div>

            <Textarea
                ref={textarea}
                id={id}
                rows={4}
                className="resize-y font-mono text-sm"
                value={data.body}
                onChange={(e) => setData('body', e.target.value)}
                disabled={!data.is_active}
            />
            <InputError message={errors.body} />

            <div className="flex flex-wrap gap-1.5">
                {placeholders.map((placeholder) => (
                    <button
                        key={placeholder}
                        type="button"
                        onClick={() => insert(placeholder)}
                        disabled={!data.is_active}
                        className="bg-accent text-accent-foreground hover:bg-accent/70 rounded-md px-2 py-1.5 font-mono text-xs disabled:opacity-50 sm:px-1.5 sm:py-0.5"
                    >
                        {placeholder}
                    </button>
                ))}
            </div>

            <div className="bg-muted/60 rounded-md p-3 text-sm">
                <p className="text-muted-foreground mb-1 text-xs font-medium">{tr('Preview with a sample token')}</p>
                <p className="[overflow-wrap:anywhere] whitespace-pre-wrap">{preview || '—'}</p>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className={cn('text-xs tabular-nums', tooLong ? 'text-destructive font-medium' : 'text-muted-foreground')}>
                    {template.channel === 'SMS'
                        ? tr(
                              '{0}/{1} characters{2}{3}',
                              sms.length,
                              sms.limit,
                              sms.unicode ? tr(' (Urdu/Unicode)') : '',
                              sms.segments > 1 ? tr(' · {0} SMS', sms.segments) : '',
                          )
                        : tr('{0} characters', Array.from(preview).length)}
                </p>
                <div className="flex gap-2">
                    <Button type="button" size="sm" variant="ghost" onClick={reset} disabled={processing} title={tr('Restore the default wording')}>
                        <RotateCcw className="size-3.5" /> {tr('Reset to default')}
                    </Button>
                    <Button type="submit" size="sm" disabled={processing || !isDirty}>
                        <Save className="size-3.5" /> {tr('Save')}
                    </Button>
                </div>
            </div>
        </form>
    );
}

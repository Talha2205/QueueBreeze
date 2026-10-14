import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { Info, TriangleAlert } from 'lucide-react';

/** Tells staff plainly when SMS and WhatsApp messages are not actually reaching patients, and why. */
export function MessagingNotice() {
    const { messaging, auth } = usePage<SharedData>().props;
    if (!messaging) return null;

    const isAdmin = auth.user.role === 'admin';
    const missing = [
        !messaging.twilio && 'TWILIO_SID and TWILIO_TOKEN',
        !messaging.sms_from && 'TWILIO_SMS_FROM',
        !messaging.whatsapp_from && 'TWILIO_WHATSAPP_FROM',
    ].filter(Boolean);

    if (messaging.mode === 'log') {
        return (
            <div className="border-token/50 bg-token-soft text-token-foreground flex gap-3 rounded-xl border p-4 text-sm dark:text-amber-100">
                <Info className="mt-0.5 size-4 shrink-0" />
                <p>
                    <span className="font-semibold">Messages are only being recorded, not sent.</span> The clinic is in log mode, so SMS and WhatsApp
                    updates are saved to the log and never reach patients' phones.{' '}
                    {isAdmin ? (
                        <Link href="/admin/settings" className="font-semibold underline underline-offset-4">
                            Switch to live sending in Clinic settings
                        </Link>
                    ) : (
                        'Ask an admin to switch the clinic to live sending.'
                    )}
                </p>
            </div>
        );
    }

    if (missing.length === 0) return null;

    return (
        <div className="border-destructive/40 bg-destructive/5 text-destructive flex gap-3 rounded-xl border p-4 text-sm">
            <TriangleAlert className="mt-0.5 size-4 shrink-0" />
            <p>
                <span className="font-semibold">SMS and WhatsApp can't be sent yet.</span> Live sending is on, but Twilio isn't set up. Add{' '}
                {missing.join(', ')} to the server's <code className="font-mono">.env</code> file.
            </p>
        </div>
    );
}

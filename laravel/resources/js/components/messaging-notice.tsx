import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { Info, TriangleAlert } from 'lucide-react';

/** Tells staff plainly when SMS messages are not actually reaching patients, and why. */
export function MessagingNotice() {
    const { messaging, auth } = usePage<SharedData>().props;
    if (!messaging) return null;

    const isAdmin = auth.user.role === 'admin';

    if (messaging.sms_driver === 'log') {
        return (
            <div className="border-token/50 bg-token-soft text-token-foreground flex gap-3 rounded-xl border p-4 text-sm dark:text-amber-100">
                <Info className="mt-0.5 size-4 shrink-0" />
                <p>
                    <span className="font-semibold">SMS messages are only being recorded, not sent.</span> The server uses{' '}
                    <code className="font-mono">SMS_DRIVER=log</code>, so SMS updates are saved to the log and never reach patients' phones. WhatsApp
                    messages still go out when you press Send.{' '}
                    {isAdmin
                        ? 'Set SMS_DRIVER=android and the gateway phone details in .env to send for real.'
                        : 'Ask an admin to connect the SMS gateway phone.'}
                </p>
            </div>
        );
    }

    if (messaging.sms_url) return null;

    return (
        <div className="border-destructive/40 bg-destructive/5 text-destructive flex gap-3 rounded-xl border p-4 text-sm">
            <TriangleAlert className="mt-0.5 size-4 shrink-0" />
            <p>
                <span className="font-semibold">SMS can't be sent yet.</span> The Android gateway is selected but{' '}
                <code className="font-mono">ANDROID_SMS_URL</code> is missing from the server's <code className="font-mono">.env</code> file.
            </p>
        </div>
    );
}

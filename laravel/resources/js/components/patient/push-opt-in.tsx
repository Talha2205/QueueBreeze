import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { enablePush, pushSupported } from '@/lib/firebase';
import { useLocale } from '@/lib/locale';
import { type FirebaseWebConfig } from '@/types';
import { router } from '@inertiajs/react';
import { BellRing, CheckCircle2, LoaderCircle } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';

export function PushOptIn({ config, publicId, enabled }: { config: FirebaseWebConfig; publicId: string; enabled: boolean }) {
    const [busy, setBusy] = useState(false);
    const { t } = useLocale();

    if (!pushSupported()) return null;

    if (enabled) {
        return (
            <p className="bg-success-soft text-success flex items-center justify-center gap-2 rounded-xl p-3 text-sm font-medium">
                <CheckCircle2 className="size-4" /> {t.push.on}
            </p>
        );
    }

    const enable = async () => {
        setBusy(true);
        try {
            await enablePush(config, publicId);
            toast.success(t.push.enabled);
            router.reload({ only: ['entry'] });
        } catch (error) {
            toast.error(error instanceof Error ? error.message : t.push.failed);
        } finally {
            setBusy(false);
        }
    };

    return (
        <Card className="gap-0 py-0">
            <CardContent className="flex flex-wrap items-center gap-4 p-5">
                <span className="bg-accent text-accent-foreground flex size-10 shrink-0 items-center justify-center rounded-lg">
                    <BellRing className="size-5" />
                </span>
                <div className="min-w-40 flex-1 text-sm">
                    <p className="font-medium">{t.push.title}</p>
                    <p className="text-muted-foreground">{t.push.text}</p>
                </div>
                <Button size="sm" onClick={enable} disabled={busy}>
                    {busy && <LoaderCircle className="size-4 animate-spin" />}
                    {t.push.turnOn}
                </Button>
            </CardContent>
        </Card>
    );
}

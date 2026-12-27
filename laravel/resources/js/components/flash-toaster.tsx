import { Toaster } from '@/components/ui/sonner';
import { trServer } from '@/lib/tr';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';

/** Shows the session flash messages from the last request as toasts. */
export function FlashToaster() {
    const { flash } = usePage<SharedData>().props;

    useEffect(() => {
        if (flash?.success) toast.success(trServer(flash.success));
        if (flash?.error) toast.error(trServer(flash.error));
    }, [flash]);

    return <Toaster position="top-right" />;
}

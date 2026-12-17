import { router, usePoll } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

/**
 * Keeps a page current without a refresh: reloads its data every 5 seconds, and at once when the tab is shown
 * again (browsers slow down hidden tabs, and staff switch to WhatsApp and back all day).
 */
export function useLiveReload(only?: string[]) {
    const options = only ? { only } : {};
    const latest = useRef(options);
    latest.current = options;

    usePoll(5000, options);

    useEffect(() => {
        const refresh = () => {
            if (document.visibilityState === 'visible') router.reload(latest.current);
        };
        document.addEventListener('visibilitychange', refresh);
        return () => document.removeEventListener('visibilitychange', refresh);
    }, []);
}

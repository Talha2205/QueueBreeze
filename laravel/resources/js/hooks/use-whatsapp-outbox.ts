import { type WhatsAppQueueRow } from '@/types';
import { router } from '@inertiajs/react';
import { useState } from 'react';

/** The WhatsApp messages still to send, and how to mark one as sent or dismissed. */
export function useWhatsAppOutbox(rows: WhatsAppQueueRow[]) {
    // Hide a row as soon as it is handled; the next poll confirms it from the server.
    const [handled, setHandled] = useState<number[]>([]);

    const close = (row: WhatsAppQueueRow, action: 'mark-sent' | 'dismiss') => {
        setHandled((ids) => [...ids, row.id]);
        router.post(
            `/notifications/${row.id}/${action}`,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onError: () => setHandled((ids) => ids.filter((id) => id !== row.id)),
            },
        );
    };

    return { visible: rows.filter((row) => !handled.includes(row.id)), close };
}

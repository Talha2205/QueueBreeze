/**
 * Every WhatsApp link opens in this one named tab. The browser reuses the tab if it is already open
 * (WhatsApp Web stays logged in), so staff are not given a new tab or a prompt for each patient.
 */
export const WHATSAPP_TARGET = 'queuecinch-whatsapp';

/** True when we opened a fresh blank tab (safe to close), false when it is an existing WhatsApp tab. */
export function isBlankTab(tab: Window | null): boolean {
    if (!tab) return false;
    try {
        return tab.location.href === 'about:blank';
    } catch {
        return false; // Cross-origin: it is already showing WhatsApp.
    }
}

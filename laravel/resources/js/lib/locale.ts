import { en, type Messages } from '@/lang/en';
import { ur } from '@/lang/ur';
import { useSyncExternalStore } from 'react';

export type Locale = 'en' | 'ur';

const STORAGE_KEY = 'locale';
const MESSAGES: Record<Locale, Messages> = { en, ur };
const listeners = new Set<() => void>();

const stored = (): Locale => {
    try {
        return localStorage.getItem(STORAGE_KEY) === 'ur' ? 'ur' : 'en';
    } catch {
        return 'en';
    }
};

let current: Locale | undefined;
const snapshot = () => (current ??= stored());

export function setLocale(locale: Locale) {
    current = locale;
    try {
        localStorage.setItem(STORAGE_KEY, locale);
    } catch {
        // Private mode: the choice just won't be remembered.
    }
    listeners.forEach((listener) => listener());
}

const subscribe = (listener: () => void) => {
    listeners.add(listener);
    return () => listeners.delete(listener);
};

/** The language of the patient-facing pages (the staff side is English only), and its texts. */
export function useLocale() {
    const locale = useSyncExternalStore<Locale>(subscribe, snapshot, () => 'en');

    return { locale, dir: locale === 'ur' ? ('rtl' as const) : ('ltr' as const), t: MESSAGES[locale] };
}

/** The server words waits in English ("40–50 minutes", "about 10 minutes", "You're next"); this puts them in the page's language. */
export function localizeWait(text: string, locale: Locale): string {
    if (locale === 'en') return text;
    const [low, high] = text.match(/\d+/g) ?? [];
    if (low === undefined) return ur.token.next;

    return high === undefined ? `تقریباً ${low} منٹ` : ur.range(low, high);
}

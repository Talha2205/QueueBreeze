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
/** For code outside components; components re-render through useLocale at the app root. */
export const getLocale = (): Locale => (current ??= stored());

const applyLocale = () => {
    document.documentElement.lang = getLocale();
    document.documentElement.dir = getLocale() === 'ur' ? 'rtl' : 'ltr';
};

export function setLocale(locale: Locale) {
    current = locale;
    try {
        localStorage.setItem(STORAGE_KEY, locale);
    } catch {
        // Private mode: the choice just won't be remembered.
    }
    applyLocale();
    listeners.forEach((listener) => listener());
}

export const initializeLocale = applyLocale;

const subscribe = (listener: () => void) => {
    listeners.add(listener);
    return () => listeners.delete(listener);
};

/** The chosen language, and the texts of the patient-facing pages. The staff side uses tr() from lib/tr.ts. */
export function useLocale() {
    const locale = useSyncExternalStore<Locale>(subscribe, getLocale, () => 'en');

    return { locale, dir: locale === 'ur' ? ('rtl' as const) : ('ltr' as const), t: MESSAGES[locale] };
}

/** The server words waits in English ("40–50 minutes", "about 10 minutes", "You're next"); this puts them in the page's language. */
export function localizeWait(text: string, locale: Locale = getLocale()): string {
    if (locale === 'en') return text;
    const [low, high] = text.match(/\d+/g) ?? [];
    if (low === undefined) return ur.token.next;

    return high === undefined ? `تقریباً ${low} منٹ` : ur.range(low, high);
}

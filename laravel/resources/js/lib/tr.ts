import { staffUr } from '@/lang/staff-ur';
import { getLocale } from '@/lib/locale';

const fill = (text: string, values: unknown[]) => text.replace(/\{(\d)\}/g, (_, index) => String(values[Number(index)] ?? ''));

/**
 * Staff-side translation: the English text is the key, Urdu comes from lang/staff-ur.ts.
 * `tr('{0} waiting', count)` keeps the sentence whole, so Urdu can put the number where it belongs.
 * A text without a translation is shown in English.
 */
export function tr(text: string, ...values: unknown[]): string {
    return fill(getLocale() === 'ur' ? (staffUr[text] ?? text) : text, values);
}

let patterns: [RegExp, string][] | undefined;

/** For finished sentences from the server ("Token A014 called."): finds the entry whose {0} slots fit the text. */
export function trServer(text: string): string {
    if (getLocale() !== 'ur') return text;
    if (staffUr[text]) return staffUr[text];
    patterns ??= Object.entries(staffUr)
        .filter(([key]) => /\{\d\}/.test(key) && /[A-Za-z]{3}/.test(key))
        .sort(([a], [b]) => b.length - a.length)
        .map(([key, urdu]) => [new RegExp('^' + key.replace(/[.*+?^$()|[\]\\]/g, '\\$&').replace(/\{\d\}/g, '(.+?)') + '$'), urdu]);
    for (const [pattern, urdu] of patterns) {
        const match = text.match(pattern);
        if (match)
            return fill(
                urdu,
                match.slice(1).map((value) => staffUr[value] ?? staffUr[value.charAt(0).toUpperCase() + value.slice(1)] ?? value),
            );
    }

    return text;
}

/** Language for dates and times. */
export const dateLocale = () => (getLocale() === 'ur' ? 'ur-PK' : undefined);

/** Keeps a phone number reading left to right inside Urdu text. */
export const ltr = (text: string) => `\u2066${text}\u2069`;

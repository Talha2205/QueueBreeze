// GSM 03.38: the characters a normal SMS can carry. Anything else (Urdu, emoji, …) switches the whole SMS to Unicode.
const GSM_BASIC =
    '@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';
const GSM_EXTENDED = '^{}\\[~]|€';

export interface SmsLength {
    /** Characters as the network counts them (extended GSM characters count twice). */
    length: number;
    unicode: boolean;
    /** Characters that fit in one SMS: 160, or 70 with Unicode. */
    limit: number;
    segments: number;
}

export function smsLength(text: string): SmsLength {
    const chars = Array.from(text);
    const unicode = chars.some((char) => !GSM_BASIC.includes(char) && !GSM_EXTENDED.includes(char));
    const length = unicode ? chars.length : chars.reduce((total, char) => total + (GSM_EXTENDED.includes(char) ? 2 : 1), 0);
    const limit = unicode ? 70 : 160;
    const segments = length <= limit ? 1 : Math.ceil(length / (unicode ? 67 : 153));

    return { length, unicode, limit, segments };
}

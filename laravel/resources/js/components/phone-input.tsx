import { CountrySelect } from '@/components/country-select';
import { Input } from '@/components/ui/input';
import { AsYouType, getCountryCallingCode, getExampleNumber, parsePhoneNumberFromString, type CountryCode } from 'libphonenumber-js';
import examples from 'libphonenumber-js/examples.mobile.json';
import { useState } from 'react';

interface PhoneInputProps {
    id?: string;
    /** Country picked first, normally the clinic's. */
    defaultCountry?: string;
    onChange: (phone: string) => void;
    autoFocus?: boolean;
    'aria-invalid'?: boolean;
}

/**
 * Country picker plus number field. Reports the number in E.164 (+447400123456) when it parses,
 * and the raw "+code number" otherwise so the server can say what is wrong with it.
 */
export function PhoneInput({ id, defaultCountry = 'PK', onChange, autoFocus, ...props }: PhoneInputProps) {
    const [country, setCountry] = useState<CountryCode>(defaultCountry.toUpperCase() as CountryCode);
    const [number, setNumber] = useState('');

    const report = (nextCountry: CountryCode, text: string) => {
        if (text.trim() === '') return onChange('');
        const parsed = parsePhoneNumberFromString(text, nextCountry);
        if (parsed?.isValid()) return onChange(parsed.number);
        onChange(text.trim().startsWith('+') ? text.trim() : `+${getCountryCallingCode(nextCountry)} ${text.trim()}`);
    };

    const changeNumber = (text: string) => {
        // Someone pasting "+44 7400…" picks the country for us.
        if (text.trim().startsWith('+')) {
            const typed = new AsYouType();
            typed.input(text);
            const detected = typed.getCountry();
            if (detected) setCountry(detected);
        }
        setNumber(text);
        report(country, text);
    };

    const changeCountry = (next: CountryCode) => {
        setCountry(next);
        report(next, number);
    };

    const example = getExampleNumber(country, examples)?.formatNational();

    return (
        <div dir="ltr" className="flex gap-2">
            <CountrySelect value={country} onChange={changeCountry} display="dial" className="shrink-0" />
            <Input
                id={id}
                type="tel"
                inputMode="tel"
                autoComplete="tel"
                autoFocus={autoFocus}
                placeholder={example ?? 'Mobile number'}
                value={number}
                onChange={(e) => changeNumber(e.target.value)}
                {...props}
            />
        </div>
    );
}

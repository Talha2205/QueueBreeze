import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { tr } from '@/lib/tr';
import { cn } from '@/lib/utils';
import { getCountries, getCountryCallingCode, type CountryCode } from 'libphonenumber-js';

const names = new Intl.DisplayNames(['en'], { type: 'region' });

/** Regional-indicator letters, which most systems draw as the country's flag. */
export function flagOf(country: string): string {
    return country.toUpperCase().replace(/./g, (letter) => String.fromCodePoint(0x1f1a5 + letter.charCodeAt(0)));
}

export const COUNTRIES = getCountries()
    .map((code) => ({ code, name: names.of(code) ?? code, dial: getCountryCallingCode(code) }))
    .sort((a, b) => a.name.localeCompare(b.name));

interface CountrySelectProps {
    id?: string;
    value: string;
    onChange: (country: CountryCode) => void;
    /** "dial" shows just the flag and +code (for phone fields); "name" shows the country name. */
    display?: 'dial' | 'name';
    className?: string;
    disabled?: boolean;
}

export function CountrySelect({ id, value, onChange, display = 'name', className, disabled }: CountrySelectProps) {
    const selected = COUNTRIES.find((country) => country.code === value);

    return (
        <Select value={value} onValueChange={(next) => onChange(next as CountryCode)} disabled={disabled}>
            <SelectTrigger id={id} className={cn(display === 'dial' && 'w-auto gap-2', className)} aria-label={tr('Country')}>
                <SelectValue>
                    {selected &&
                        (display === 'dial' ? (
                            <span className="flex items-center gap-1.5 tabular-nums">
                                <span aria-hidden>{flagOf(selected.code)}</span>+{selected.dial}
                            </span>
                        ) : (
                            <span className="flex items-center gap-2">
                                <span aria-hidden>{flagOf(selected.code)}</span>
                                {selected.name}
                            </span>
                        ))}
                </SelectValue>
            </SelectTrigger>
            <SelectContent className="max-h-80">
                {COUNTRIES.map((country) => (
                    <SelectItem key={country.code} value={country.code}>
                        <span className="flex items-center gap-2">
                            <span aria-hidden>{flagOf(country.code)}</span>
                            <span>{country.name}</span>
                            <span className="text-muted-foreground tabular-nums">+{country.dial}</span>
                        </span>
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

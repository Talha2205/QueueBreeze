import { Button } from '@/components/ui/button';
import { setLocale, useLocale } from '@/lib/locale';

/** Switches the whole app between English and Urdu. It names the language it switches to. */
export function LanguageToggle() {
    const { locale } = useLocale();
    const next = locale === 'en' ? 'ur' : 'en';

    return (
        <Button variant="ghost" lang={next} className="px-2.5 sm:px-3" onClick={() => setLocale(next)}>
            {next === 'ur' ? 'اردو' : 'English'}
        </Button>
    );
}

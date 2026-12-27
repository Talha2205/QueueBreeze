import { cn } from '@/lib/utils';

/** An on/off setting as a full-width row: the whole row is the switch. */
export function SwitchField({
    label,
    hint,
    checked,
    onChange,
}: {
    label: string;
    hint: string;
    checked: boolean;
    onChange: (value: boolean) => void;
}) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={checked}
            onClick={() => onChange(!checked)}
            className="hover:bg-muted/50 focus-visible:ring-ring flex w-full items-center justify-between gap-4 rounded-lg border p-4 text-start transition-colors outline-none focus-visible:ring-2"
        >
            <span className="min-w-0">
                <span className="block text-sm font-medium">{label}</span>
                <span className="text-muted-foreground mt-0.5 block text-sm">{hint}</span>
            </span>
            <span
                aria-hidden
                className={cn('flex h-6 w-11 shrink-0 rounded-full p-0.5 transition-colors', checked ? 'bg-primary' : 'bg-muted-foreground/40')}
            >
                <span className={cn('size-5 rounded-full bg-white shadow-sm transition-transform', checked && 'translate-x-5 rtl:-translate-x-5')} />
            </span>
        </button>
    );
}

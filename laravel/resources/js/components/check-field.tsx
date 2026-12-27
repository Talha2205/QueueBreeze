import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

/** A labelled checkbox with an optional hint line, for boolean form fields. */
export function CheckField({
    id,
    label,
    hint,
    checked,
    onChange,
}: {
    id: string;
    label: string;
    hint?: string;
    checked: boolean;
    onChange: (value: boolean) => void;
}) {
    return (
        <div className="flex items-start gap-3">
            <Checkbox id={id} checked={checked} onCheckedChange={(value) => onChange(value === true)} className="mt-0.5" />
            <div className="grid gap-1">
                <Label htmlFor={id}>{label}</Label>
                {hint && <p className="text-muted-foreground text-sm">{hint}</p>}
            </div>
        </div>
    );
}

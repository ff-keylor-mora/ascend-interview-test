import { Trash2 } from 'lucide-react';
import { Button } from '../ui/button';
import { Input } from '../ui/input';
import type { ShiftInput } from './types';

type Props = {
    idPrefix: string;
    shift: ShiftInput;
    onChange: (shift: ShiftInput) => void;
    onRemove: () => void;
    errors?: { opens_at?: string; closes_at?: string; note?: string };
    withNote?: boolean;
};

export function ShiftFields({ idPrefix, shift, onChange, onRemove, errors = {}, withNote = false }: Props) {
    const errorText = errors.opens_at ?? errors.closes_at ?? errors.note;
    return (
        <div className="rounded-lg border border-line bg-stone-50 p-2">
            <div className="flex flex-wrap items-end gap-2">
                <div className="min-w-28 flex-1">
                    <label htmlFor={`${idPrefix}-opens`} className="block text-xs font-semibold text-muted">
                        Opens
                    </label>
                    <Input
                        id={`${idPrefix}-opens`}
                        type="time"
                        step={300}
                        value={shift.opens_at}
                        onChange={(e) => onChange({ ...shift, opens_at: e.target.value })}
                        aria-invalid={errors.opens_at ? true : undefined}
                    />
                </div>
                <div className="min-w-28 flex-1">
                    <label htmlFor={`${idPrefix}-closes`} className="block text-xs font-semibold text-muted">
                        Closes
                    </label>
                    <Input
                        id={`${idPrefix}-closes`}
                        type="time"
                        step={300}
                        value={shift.closes_at}
                        onChange={(e) => onChange({ ...shift, closes_at: e.target.value })}
                        aria-invalid={errors.closes_at ? true : undefined}
                    />
                </div>
                <Button variant="danger-ghost" size="icon" aria-label="Remove this shift" onClick={onRemove}>
                    <Trash2 />
                </Button>
            </div>
            {withNote && (
                <div className="mt-2">
                    <label htmlFor={`${idPrefix}-note`} className="sr-only">
                        Note for this shift
                    </label>
                    <Input
                        id={`${idPrefix}-note`}
                        placeholder="Note (optional), e.g. Seniors only"
                        maxLength={120}
                        value={shift.note ?? ''}
                        onChange={(e) => onChange({ ...shift, note: e.target.value })}
                    />
                </div>
            )}
            {errorText && (
                <p role="alert" className="mt-1.5 text-sm font-medium text-stop-700">
                    {errorText}
                </p>
            )}
        </div>
    );
}

import { useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { cn } from '../../lib/utils';
import { Button } from '../ui/button';
import { Field } from '../ui/field';
import { Input } from '../ui/input';
import { ShiftFields } from './ShiftFields';
import { suggestNextShift, type ShiftInput } from './types';

type Data = { date: string; is_closed: boolean; note: string; shifts: ShiftInput[] };

export function OverrideForm({ today }: { today: string }) {
    const form = useForm<Data>({ date: today, is_closed: true, note: '', shifts: [suggestNextShift()] });
    const errors = form.errors as Record<string, string | undefined>;

    function save(event: FormEvent) {
        event.preventDefault();
        form.post('/admin/schedule/overrides', {
            preserveScroll: true,
            onSuccess: () => form.reset('note'),
        });
    }

    const choice = (closed: boolean, label: string, hint: string) => (
        <label
            className={cn(
                'flex min-h-11 flex-1 cursor-pointer items-start gap-2 rounded-lg border p-3',
                form.data.is_closed === closed ? 'border-brand-600 bg-brand-50' : 'border-line',
            )}
        >
            <input
                type="radio"
                name="is_closed"
                className="mt-1 size-5 accent-brand-700"
                checked={form.data.is_closed === closed}
                onChange={() => form.setData('is_closed', closed)}
            />
            <span>
                <span className="block font-semibold">{label}</span>
                <span className="text-sm text-muted">{hint}</span>
            </span>
        </label>
    );

    return (
        <form onSubmit={save} className="space-y-4">
            <Field label="Date" htmlFor="override-date" error={errors.date}>
                <Input
                    id="override-date"
                    type="date"
                    min={today}
                    value={form.data.date}
                    onChange={(e) => form.setData('date', e.target.value)}
                    aria-invalid={errors.date ? true : undefined}
                    className="max-w-56"
                />
            </Field>

            <fieldset>
                <legend className="mb-1.5 text-sm font-semibold">On this day the pantry is…</legend>
                <div className="flex flex-col gap-2 sm:flex-row">
                    {choice(true, 'Closed all day', 'e.g. a holiday')}
                    {choice(false, 'Open with special hours', 'replaces the weekly hours')}
                </div>
            </fieldset>

            {!form.data.is_closed && (
                <div className="space-y-2">
                    {form.data.shifts.map((shift, i) => (
                        <ShiftFields
                            key={i}
                            idPrefix={`o-${i}`}
                            shift={shift}
                            errors={{
                                opens_at: errors[`shifts.${i}.opens_at`],
                                closes_at: errors[`shifts.${i}.closes_at`],
                            }}
                            onChange={(next) =>
                                form.setData(
                                    'shifts',
                                    form.data.shifts.map((x, j) => (j === i ? next : x)),
                                )
                            }
                            onRemove={() =>
                                form.setData(
                                    'shifts',
                                    form.data.shifts.filter((_, j) => j !== i),
                                )
                            }
                        />
                    ))}
                    {errors.shifts && (
                        <p role="alert" className="text-sm font-medium text-stop-700">
                            {errors.shifts}
                        </p>
                    )}
                    <Button
                        variant="ghost"
                        size="sm"
                        className="text-brand-700"
                        onClick={() =>
                            form.setData('shifts', [...form.data.shifts, suggestNextShift(form.data.shifts.at(-1))])
                        }
                    >
                        <Plus /> Add shift
                    </Button>
                </div>
            )}

            <Field
                label="Note for the public page (optional)"
                htmlFor="override-note"
                error={errors.note}
                hint="e.g. “Closed for Christmas” or “Extra holiday distribution”"
            >
                <Input
                    id="override-note"
                    maxLength={120}
                    value={form.data.note}
                    onChange={(e) => form.setData('note', e.target.value)}
                />
            </Field>

            <div className="flex justify-end">
                <Button type="submit" disabled={form.processing}>
                    {form.processing ? 'Saving…' : 'Save date'}
                </Button>
            </div>
        </form>
    );
}

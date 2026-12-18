import { useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { Button } from '../ui/button';
import { Card, CardDescription, CardTitle } from '../ui/card';
import { ShiftFields } from './ShiftFields';
import { suggestNextShift, type ShiftInput, type WeeklyDay } from './types';

type FlatShift = ShiftInput & { weekday: number };

export function WeeklyEditor({ initial }: { initial: WeeklyDay[] }) {
    const form = useForm<{ days: WeeklyDay[] }>({ days: initial });

    // The server receives one flat list; remember each shift's index to show its errors.
    const flatIndex = new Map<string, number>();
    let counter = 0;
    form.data.days.forEach((day, d) => day.shifts.forEach((_, s) => flatIndex.set(`${d}-${s}`, counter++)));

    function updateDay(dayIndex: number, shifts: ShiftInput[]) {
        form.setData(
            'days',
            form.data.days.map((day, i) => (i === dayIndex ? { ...day, shifts } : day)),
        );
    }

    function errorsFor(dayIndex: number, shiftIndex: number) {
        const i = flatIndex.get(`${dayIndex}-${shiftIndex}`);
        const errors = form.errors as Record<string, string | undefined>;
        return {
            opens_at: errors[`shifts.${i}.opens_at`],
            closes_at: errors[`shifts.${i}.closes_at`],
            note: errors[`shifts.${i}.note`],
        };
    }

    function save(event: FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            shifts: data.days.flatMap((day) =>
                day.shifts.map((s): FlatShift => ({ weekday: day.weekday, ...s, note: s.note ?? '' })),
            ),
        }));
        form.put('/admin/schedule/weekly', {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    }

    return (
        <Card>
            <CardTitle>Weekly schedule</CardTitle>
            <CardDescription>The regular hours, repeated every week. A day with no shifts is closed.</CardDescription>
            <form onSubmit={save} className="mt-4">
                <ul className="divide-y divide-line">
                    {form.data.days.map((day, d) => (
                        <li key={day.weekday} className="py-3">
                            <div className="mb-2 flex items-center justify-between gap-2">
                                <h3 className="font-semibold">{day.name}</h3>
                                {day.shifts.length === 0 && (
                                    <span className="rounded-full bg-stone-200 px-2 py-0.5 text-sm font-semibold text-muted">
                                        Closed
                                    </span>
                                )}
                            </div>
                            <div className="space-y-2">
                                {day.shifts.map((shift, s) => (
                                    <ShiftFields
                                        key={s}
                                        idPrefix={`w${day.weekday}-${s}`}
                                        shift={shift}
                                        withNote
                                        errors={errorsFor(d, s)}
                                        onChange={(next) =>
                                            updateDay(
                                                d,
                                                day.shifts.map((x, i) => (i === s ? next : x)),
                                            )
                                        }
                                        onRemove={() =>
                                            updateDay(
                                                d,
                                                day.shifts.filter((_, i) => i !== s),
                                            )
                                        }
                                    />
                                ))}
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    className="text-brand-700"
                                    onClick={() => updateDay(d, [...day.shifts, suggestNextShift(day.shifts.at(-1))])}
                                >
                                    <Plus /> Add shift{day.shifts.length > 0 ? '' : ` on ${day.name}`}
                                </Button>
                            </div>
                        </li>
                    ))}
                </ul>
                <div className="sticky bottom-20 mt-2 flex items-center justify-end gap-3 rounded-lg bg-white/95 py-2 lg:bottom-0">
                    {form.isDirty && <span className="text-sm font-semibold text-notice-900">Unsaved changes</span>}
                    <Button type="submit" disabled={form.processing || !form.isDirty}>
                        {form.processing ? 'Saving…' : 'Save weekly schedule'}
                    </Button>
                </div>
            </form>
        </Card>
    );
}

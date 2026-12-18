import { router } from '@inertiajs/react';
import { CalendarX2, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { OverrideForm } from '../../components/schedule/OverrideForm';
import type { OverrideRow, PreviewDay, WeeklyDay } from '../../components/schedule/types';
import { WeeklyEditor } from '../../components/schedule/WeeklyEditor';
import { Button } from '../../components/ui/button';
import { Card, CardDescription, CardTitle } from '../../components/ui/card';
import { ConfirmDialog } from '../../components/ui/dialog';
import AdminLayout from '../../layouts/AdminLayout';
import { cn } from '../../lib/utils';

type Props = {
    timezone: string;
    today: string;
    weekly: WeeklyDay[];
    overrides: OverrideRow[];
    preview: PreviewDay[];
};

export default function ScheduleIndex({ timezone, today, weekly, overrides, preview }: Props) {
    const [toDelete, setToDelete] = useState<OverrideRow | null>(null);

    return (
        <AdminLayout title="Schedule" description={`Opening hours for the public page. Times are in ${timezone}.`}>
            <div className="space-y-4">
                <Card>
                    <CardTitle>Next 7 days</CardTitle>
                    <CardDescription>What visitors will see, including special dates.</CardDescription>
                    <ul className="mt-3 divide-y divide-line">
                        {preview.map((day) => (
                            <li
                                key={day.date}
                                className={cn('flex flex-wrap gap-x-3 py-2', day.isToday && 'font-semibold')}
                            >
                                <span className="w-28 shrink-0">
                                    {day.isToday ? 'Today' : day.label}
                                    {day.isOverride && (
                                        <span className="ml-1 rounded bg-notice-50 px-1 text-xs font-semibold text-notice-900">
                                            special
                                        </span>
                                    )}
                                </span>
                                <span className={cn('flex-1', day.hours.length === 0 && 'text-muted')}>
                                    {day.hours.length === 0 ? 'Closed' : day.hours.join(', ')}
                                    {day.note && (
                                        <span className="block text-sm font-normal text-muted">{day.note}</span>
                                    )}
                                </span>
                            </li>
                        ))}
                    </ul>
                </Card>

                <WeeklyEditor initial={weekly} />

                <Card>
                    <CardTitle>Special dates</CardTitle>
                    <CardDescription>
                        Close on a holiday or open with different hours. A special date replaces the weekly hours for
                        that day.
                    </CardDescription>

                    {overrides.length > 0 && (
                        <ul className="mt-4 divide-y divide-line rounded-lg border border-line">
                            {overrides.map((o) => (
                                <li key={o.id} className="flex items-center gap-2 py-2 pr-1 pl-3">
                                    <div className="min-w-0 flex-1">
                                        <p className="font-semibold">{o.label}</p>
                                        <p className="text-sm text-muted">
                                            {o.isClosed ? (
                                                <span className="inline-flex items-center gap-1">
                                                    <CalendarX2 className="size-4" aria-hidden /> Closed
                                                </span>
                                            ) : (
                                                o.hours.join(', ')
                                            )}
                                            {o.note && ` · ${o.note}`}
                                        </p>
                                    </div>
                                    <Button
                                        variant="danger-ghost"
                                        size="icon"
                                        aria-label={`Remove special hours for ${o.label}`}
                                        onClick={() => setToDelete(o)}
                                    >
                                        <Trash2 />
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}

                    <div className="mt-5 border-t border-line pt-4">
                        <h3 className="mb-3 font-semibold">Add or change a date</h3>
                        <OverrideForm today={today} />
                    </div>
                </Card>
            </div>

            <ConfirmDialog
                open={toDelete !== null}
                onOpenChange={(open) => !open && setToDelete(null)}
                title={`Remove special hours for ${toDelete?.label ?? ''}?`}
                description="The regular weekly hours will apply on that day again."
                confirmLabel="Remove"
                destructive
                onConfirm={() =>
                    toDelete &&
                    router.delete(`/admin/schedule/overrides/${toDelete.id}`, {
                        preserveScroll: true,
                        onFinish: () => setToDelete(null),
                    })
                }
            />
        </AdminLayout>
    );
}

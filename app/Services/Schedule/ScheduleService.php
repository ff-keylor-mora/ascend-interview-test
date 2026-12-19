<?php

declare(strict_types=1);

namespace App\Services\Schedule;

use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WeeklyShift;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Writes the weekly template and date overrides.
 *
 * @phpstan-type ShiftInput array{opens_at: string, closes_at: string, note?: string|null}
 * @phpstan-type WeeklyShiftInput array{weekday: int, opens_at: string, closes_at: string, note?: string|null}
 */
final class ScheduleService
{
    /**
     * Replace the whole weekly template.
     *
     * @param  list<WeeklyShiftInput>  $shifts
     */
    public function saveWeekly(array $shifts): void
    {
        DB::transaction(function () use ($shifts): void {
            WeeklyShift::query()->delete();

            foreach ($shifts as $shift) {
                WeeklyShift::create([
                    'weekday' => $shift['weekday'],
                    'opens_at' => $shift['opens_at'],
                    'closes_at' => $shift['closes_at'],
                    'note' => $this->cleanNote($shift['note'] ?? null),
                ]);
            }

            Setting::bumpContentVersion(); // bulk delete above fires no model events
        });
    }

    /**
     * Create or replace the override for a date.
     *
     * @param  list<ShiftInput>  $shifts  ignored when $isClosed
     */
    public function saveOverride(CarbonImmutable $date, bool $isClosed, ?string $note, array $shifts): ScheduleOverride
    {
        return DB::transaction(function () use ($date, $isClosed, $note, $shifts): ScheduleOverride {
            $override = ScheduleOverride::query()->whereDate('date', $date->toDateString())->first()
                ?? new ScheduleOverride(['date' => $date->toDateString()]);

            $override->fill(['is_closed' => $isClosed, 'note' => $this->cleanNote($note)])->save();
            $override->shifts()->delete();

            if (! $isClosed) {
                foreach ($shifts as $shift) {
                    $override->shifts()->create(['opens_at' => $shift['opens_at'], 'closes_at' => $shift['closes_at']]);
                }
            }

            Setting::bumpContentVersion();

            return $override;
        });
    }

    public function deleteOverride(ScheduleOverride $override): void
    {
        $override->delete();
    }

    private function cleanNote(?string $note): ?string
    {
        $note = trim((string) $note);

        return $note === '' ? null : $note;
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Schedule;

use App\Models\OverrideShift;
use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WeeklyShift;
use Carbon\CarbonImmutable;

/**
 * Turns the weekly template + date overrides into concrete opening hours.
 * A date override (closed or special hours) fully replaces that day's template.
 */
final class ScheduleResolver
{
    public function day(CarbonImmutable $date): ScheduleDay
    {
        return $this->range($date, 1)[0];
    }

    /**
     * @return list<ScheduleDay>
     */
    public function week(CarbonImmutable $start): array
    {
        return $this->range($start, 7);
    }

    /**
     * @param  int<1, max>  $days
     * @return non-empty-list<ScheduleDay>
     */
    public function range(CarbonImmutable $start, int $days): array
    {
        $tz = Setting::timezone();
        // Keep the calendar date the caller meant, interpreted in the pantry timezone.
        $first = CarbonImmutable::parse($start->toDateString(), $tz)->startOfDay();
        $afterLast = $first->addDays($days);

        $overrides = ScheduleOverride::query()
            ->with('shifts')
            ->where('date', '>=', $first->toDateString())
            ->where('date', '<', $afterLast->toDateString())
            ->get()
            ->keyBy(fn (ScheduleOverride $o) => $o->date->toDateString());

        $weekly = WeeklyShift::query()->orderBy('opens_at')->get()->groupBy('weekday');

        $result = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $first->addDays($i);
            /** @var ScheduleOverride|null $override */
            $override = $overrides->get($date->toDateString());

            if ($override !== null) {
                $shifts = $override->is_closed
                    ? []
                    : $override->shifts->map(fn (OverrideShift $s) => Shift::on($date, $s->opens_at, $s->closes_at))->values()->all();
                $result[] = new ScheduleDay($date, $shifts, isOverride: true, note: $override->note);

                continue;
            }

            $shifts = $weekly->get($date->dayOfWeek, collect())
                ->map(fn (WeeklyShift $s) => Shift::on($date, $s->opens_at, $s->closes_at, $s->note))
                ->values()
                ->all();
            $result[] = new ScheduleDay($date, $shifts);
        }

        return $result;
    }
}

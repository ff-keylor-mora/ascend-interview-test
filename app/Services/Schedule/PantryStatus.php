<?php

declare(strict_types=1);

namespace App\Services\Schedule;

use App\Models\Setting;
use Carbon\CarbonImmutable;

/**
 * Is the pantry open right now? Always computed in the pantry timezone.
 */
final class PantryStatus
{
    public function __construct(private readonly ScheduleResolver $resolver) {}

    public function now(): PantryStatusResult
    {
        return $this->at(CarbonImmutable::now(Setting::timezone()));
    }

    public function at(CarbonImmutable $moment): PantryStatusResult
    {
        $moment = $moment->setTimezone(Setting::timezone());
        $lookahead = max(1, (int) config('pantry.next_opening_lookahead_days'));
        $days = $this->resolver->range($moment, $lookahead);
        $today = $days[0];

        $current = null;
        foreach ($today->shifts as $shift) {
            if ($shift->contains($moment)) {
                $current = $shift;
                break;
            }
        }

        $next = null;
        foreach ($days as $day) {
            foreach ($day->shifts as $shift) {
                if ($shift->opensAt->greaterThan($moment)) {
                    $next = $shift;
                    break 2;
                }
            }
        }

        return new PantryStatusResult($moment, $today, $current, $next);
    }
}

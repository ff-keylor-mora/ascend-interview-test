<?php

declare(strict_types=1);

namespace App\Services\Schedule;

use Carbon\CarbonImmutable;

/**
 * The resolved opening hours of one date.
 */
final readonly class ScheduleDay
{
    /**
     * @param  list<Shift>  $shifts  ordered by opening time; empty = closed
     * @param  bool  $isOverride  true when a date override replaced the weekly template
     * @param  string|null  $note  note of the date override (e.g. "Closed for Christmas")
     */
    public function __construct(
        public CarbonImmutable $date,
        public array $shifts,
        public bool $isOverride = false,
        public ?string $note = null,
    ) {}

    public function isClosed(): bool
    {
        return $this->shifts === [];
    }

    /**
     * @return list<string> e.g. ["9:00 AM – 12:00 PM", "2:00 PM – 4:00 PM"]
     */
    public function hourLabels(): array
    {
        return array_map(fn (Shift $s) => $s->label(), $this->shifts);
    }
}

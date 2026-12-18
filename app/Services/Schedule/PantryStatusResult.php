<?php

declare(strict_types=1);

namespace App\Services\Schedule;

use App\Support\TimeFormat;
use Carbon\CarbonImmutable;

final readonly class PantryStatusResult
{
    public function __construct(
        public CarbonImmutable $moment,
        public ScheduleDay $today,
        public ?Shift $currentShift,
        public ?Shift $nextOpening,
    ) {}

    public function isOpen(): bool
    {
        return $this->currentShift !== null;
    }

    /** "OPEN" / "CLOSED" — always shown with an icon, never color alone. */
    public function headline(): string
    {
        return $this->isOpen() ? 'Open now' : 'Closed now';
    }

    /**
     * "Until 12:00 PM" / "Opens today at 2:00 PM" / "Opens tomorrow at 9:00 AM" / "Opens Tuesday at 9:00 AM".
     */
    public function detail(): string
    {
        if ($this->currentShift !== null) {
            $detail = 'Closes at '.TimeFormat::time($this->currentShift->closesAt);

            if ($this->nextOpening !== null && $this->nextOpening->opensAt->isSameDay($this->moment)) {
                $detail .= ' · Opens again at '.TimeFormat::time($this->nextOpening->opensAt);
            }

            return $detail;
        }

        if ($this->nextOpening === null) {
            return 'No upcoming opening hours are scheduled.';
        }

        return 'Opens '.TimeFormat::relativeDay($this->nextOpening->opensAt, $this->moment).' at '.TimeFormat::time($this->nextOpening->opensAt);
    }

    /** Today's closing time (last shift of the day), or null when closed all day. */
    public function closesToday(): ?CarbonImmutable
    {
        $shifts = $this->today->shifts;

        return $shifts === [] ? null : $shifts[array_key_last($shifts)]->closesAt;
    }
}

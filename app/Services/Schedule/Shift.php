<?php

declare(strict_types=1);

namespace App\Services\Schedule;

use App\Support\TimeFormat;
use Carbon\CarbonImmutable;

/**
 * One opening period on a concrete date, in the pantry timezone.
 */
final readonly class Shift
{
    public function __construct(
        public CarbonImmutable $opensAt,
        public CarbonImmutable $closesAt,
        public ?string $note = null,
    ) {}

    public static function on(CarbonImmutable $date, string $opens, string $closes, ?string $note = null): self
    {
        return new self(
            $date->setTimeFromTimeString($opens),
            $date->setTimeFromTimeString($closes),
            $note,
        );
    }

    public function contains(CarbonImmutable $moment): bool
    {
        return $moment->greaterThanOrEqualTo($this->opensAt) && $moment->lessThan($this->closesAt);
    }

    /** "9:00 AM – 12:00 PM" */
    public function label(): string
    {
        return TimeFormat::range($this->opensAt, $this->closesAt);
    }
}

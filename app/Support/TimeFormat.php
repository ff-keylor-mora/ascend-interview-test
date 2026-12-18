<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Human-friendly, US-English date/time strings for the pantry.
 */
final class TimeFormat
{
    /** "9:00 AM" */
    public static function time(CarbonImmutable $time): string
    {
        return $time->format('g:i A');
    }

    /** "9:00 AM – 12:00 PM" */
    public static function range(CarbonImmutable $from, CarbonImmutable $to): string
    {
        return self::time($from).' – '.self::time($to);
    }

    /** "Thu, Dec 24" */
    public static function shortDate(CarbonImmutable $date): string
    {
        return $date->format('D, M j');
    }

    /** "today" / "tomorrow" / "Tuesday" (within a week) / "Tue, Jan 6" */
    public static function relativeDay(CarbonImmutable $date, CarbonImmutable $from): string
    {
        $days = (int) $from->startOfDay()->diffInDays($date->startOfDay());

        return match (true) {
            $days === 0 => 'today',
            $days === 1 => 'tomorrow',
            $days < 7 => $date->format('l'),
            default => self::shortDate($date),
        };
    }

    /** "09:00" → "9:00 AM" (for HH:MM strings stored in the database). */
    public static function clock(string $hhmm): string
    {
        return self::time(CarbonImmutable::createFromFormat('H:i', $hhmm) ?: CarbonImmutable::now());
    }
}

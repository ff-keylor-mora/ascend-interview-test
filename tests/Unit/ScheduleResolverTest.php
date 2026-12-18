<?php

declare(strict_types=1);

use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WeeklyShift;
use App\Services\Schedule\ScheduleResolver;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    Setting::put('timezone', 'America/New_York');
    // Tuesday: two shifts. Thursday: one.
    WeeklyShift::factory()->create(['weekday' => 2, 'opens_at' => '14:00', 'closes_at' => '16:00']);
    WeeklyShift::factory()->create(['weekday' => 2, 'opens_at' => '09:00', 'closes_at' => '12:00', 'note' => 'Seniors first']);
    WeeklyShift::factory()->create(['weekday' => 4, 'opens_at' => '10:00', 'closes_at' => '13:00']);
    $this->resolver = app(ScheduleResolver::class);
});

function nyDate(string $date): CarbonImmutable
{
    return CarbonImmutable::parse($date, 'America/New_York');
}

it('builds a week from the weekly template', function (): void {
    $week = $this->resolver->week(nyDate('2026-12-21')); // Monday

    expect($week)->toHaveCount(7)
        ->and($week[0]->isClosed())->toBeTrue()                     // Mon
        ->and($week[1]->hourLabels())->toBe(['9:00 AM – 12:00 PM', '2:00 PM – 4:00 PM']) // Tue, sorted
        ->and($week[1]->shifts[0]->note)->toBe('Seniors first')
        ->and($week[3]->hourLabels())->toBe(['10:00 AM – 1:00 PM']) // Thu
        ->and($week[6]->date->toDateString())->toBe('2026-12-27');
});

it('closes a day with a closed override', function (): void {
    ScheduleOverride::create(['date' => '2026-12-24', 'is_closed' => true, 'note' => 'Closed for Christmas Eve']);

    $day = $this->resolver->day(nyDate('2026-12-24'));

    expect($day->isClosed())->toBeTrue()
        ->and($day->isOverride)->toBeTrue()
        ->and($day->note)->toBe('Closed for Christmas Eve');
});

it('replaces the template with special hours', function (): void {
    $override = ScheduleOverride::create(['date' => '2026-12-26', 'is_closed' => false]);
    $override->shifts()->create(['opens_at' => '10:00', 'closes_at' => '14:00']);

    $saturday = $this->resolver->day(nyDate('2026-12-26'));

    expect($saturday->hourLabels())->toBe(['10:00 AM – 2:00 PM'])->and($saturday->isOverride)->toBeTrue();
});

it('includes overrides on the last day of the range', function (): void {
    ScheduleOverride::create(['date' => '2026-12-27', 'is_closed' => true]);

    $week = $this->resolver->week(nyDate('2026-12-21'));

    expect($week[6]->isOverride)->toBeTrue();
});

it('keeps the calendar date of the start even if it is in another timezone', function (): void {
    // 2026-12-22 23:30 in New York is already Dec 23 in UTC.
    $start = nyDate('2026-12-22 23:30')->setTimezone('UTC');

    expect($this->resolver->day(nyDate('2026-12-22 23:30'))->date->toDateString())->toBe('2026-12-22')
        ->and($this->resolver->day($start)->date->toDateString())->toBe('2026-12-23');
});

it('builds shift times in the pantry timezone', function (): void {
    $tuesday = $this->resolver->day(nyDate('2026-12-22'));

    expect($tuesday->shifts[0]->opensAt->toIso8601String())->toBe('2026-12-22T09:00:00-05:00');
});

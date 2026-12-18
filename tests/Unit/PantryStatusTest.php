<?php

declare(strict_types=1);

use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WeeklyShift;
use App\Services\Schedule\PantryStatus;
use App\Services\Schedule\PantryStatusResult;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    Setting::put('timezone', 'America/New_York');
    WeeklyShift::factory()->create(['weekday' => 2, 'opens_at' => '09:00', 'closes_at' => '12:00']); // Tue
    WeeklyShift::factory()->create(['weekday' => 2, 'opens_at' => '14:00', 'closes_at' => '16:00']); // Tue
    WeeklyShift::factory()->create(['weekday' => 4, 'opens_at' => '10:00', 'closes_at' => '13:00']); // Thu
});

function statusAt(string $localTime, string $tz = 'America/New_York'): PantryStatusResult
{
    test()->travelTo(CarbonImmutable::parse($localTime, $tz));

    return app(PantryStatus::class)->now();
}

it('reports open/closed through a day with two shifts', function (string $time, bool $open, string $detail): void {
    $status = statusAt("2026-12-22 {$time}");

    expect($status->isOpen())->toBe($open)
        ->and($status->headline())->toBe($open ? 'Open now' : 'Closed now')
        ->and($status->detail())->toBe($detail);
})->with([
    'before opening' => ['08:30', false, 'Opens today at 9:00 AM'],
    'at opening' => ['09:00', true, 'Closes at 12:00 PM · Opens again at 2:00 PM'],
    'during morning' => ['10:15', true, 'Closes at 12:00 PM · Opens again at 2:00 PM'],
    'at closing (closed)' => ['12:00', false, 'Opens today at 2:00 PM'],
    'between shifts' => ['13:00', false, 'Opens today at 2:00 PM'],
    'last shift' => ['15:59', true, 'Closes at 4:00 PM'],
    'after closing' => ['16:30', false, 'Opens Thursday at 10:00 AM'],
]);

it('says "tomorrow" just before midnight', function (): void {
    expect(statusAt('2026-12-23 23:59')->detail())->toBe('Opens tomorrow at 10:00 AM');
});

it('skips a closed override when looking for the next opening', function (): void {
    ScheduleOverride::create(['date' => '2026-12-24', 'is_closed' => true]);

    expect(statusAt('2026-12-23 12:00')->detail())->toBe('Opens Tuesday at 9:00 AM');
});

it('uses a full date when the next opening is more than a week away', function (): void {
    ScheduleOverride::create(['date' => '2026-12-24', 'is_closed' => true]);
    ScheduleOverride::create(['date' => '2026-12-29', 'is_closed' => true]);
    ScheduleOverride::create(['date' => '2026-12-31', 'is_closed' => true]);

    expect(statusAt('2026-12-23 12:00')->detail())->toBe('Opens Tue, Jan 5 at 9:00 AM');
});

it('opens on a special-hours override', function (): void {
    $override = ScheduleOverride::create(['date' => '2026-12-26', 'is_closed' => false]);
    $override->shifts()->create(['opens_at' => '10:00', 'closes_at' => '14:00']);

    expect(statusAt('2026-12-26 11:00')->isOpen())->toBeTrue();
});

it('uses the pantry timezone, not the server clock in UTC', function (): void {
    // 15:00 UTC = 10:00 in New York (open), even though it is 15:00 on the server.
    $status = statusAt('2026-12-22 15:00', 'UTC');

    expect($status->isOpen())->toBeTrue()
        ->and($status->moment->getTimezone()->getName())->toBe('America/New_York')
        ->and($status->closesToday()?->format('g:i A'))->toBe('4:00 PM');
});

it('follows a timezone change in settings', function (): void {
    Setting::put('timezone', 'America/Los_Angeles');

    // 17:30 in New York = 14:30 in Los Angeles → Tuesday afternoon shift is open there.
    expect(statusAt('2026-12-22 17:30')->isOpen())->toBeTrue();
});

it('handles the daylight saving time change', function (): void {
    WeeklyShift::factory()->create(['weekday' => 0, 'opens_at' => '09:00', 'closes_at' => '12:00']);

    // 2027-03-14: clocks jump from 2:00 to 3:00 AM in New York.
    $status = statusAt('2027-03-14 10:00');

    expect($status->isOpen())->toBeTrue()
        ->and($status->currentShift?->opensAt->toIso8601String())->toBe('2027-03-14T09:00:00-04:00');
});

it('explains when nothing is scheduled', function (): void {
    WeeklyShift::query()->delete();

    $status = statusAt('2026-12-22 10:00');

    expect($status->isOpen())->toBeFalse()
        ->and($status->detail())->toBe('No upcoming opening hours are scheduled.')
        ->and($status->closesToday())->toBeNull();
});

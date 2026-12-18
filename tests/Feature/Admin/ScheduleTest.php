<?php

declare(strict_types=1);

use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WeeklyShift;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    Setting::put('timezone', 'America/New_York');
    $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00', 'America/New_York')); // Monday
});

it('requires login', function (): void {
    $this->get('/admin/schedule')->assertRedirect('/admin/login');
    $this->put('/admin/schedule/weekly', ['shifts' => []])->assertRedirect('/admin/login');
});

it('shows the weekly template (Monday first), upcoming overrides and a 7-day preview', function (): void {
    WeeklyShift::factory()->create(['weekday' => 2, 'opens_at' => '09:00', 'closes_at' => '12:00', 'note' => 'Bring bags']);
    ScheduleOverride::create(['date' => '2026-12-01', 'is_closed' => true]); // past: hidden
    ScheduleOverride::create(['date' => '2026-12-24', 'is_closed' => true, 'note' => 'Holiday']);

    actingAsAdmin()->get('/admin/schedule')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Schedule/Index')
            ->where('timezone', 'America/New_York')
            ->where('today', '2026-12-21')
            ->has('weekly', 7)
            ->where('weekly.0.name', 'Monday')
            ->where('weekly.6.name', 'Sunday')
            ->where('weekly.1.shifts.0', ['opens_at' => '09:00', 'closes_at' => '12:00', 'note' => 'Bring bags'])
            ->has('overrides', 1)
            ->where('overrides.0.label', 'Thu, Dec 24')
            ->has('preview', 7)
            ->where('preview.0.isToday', true)
            ->where('preview.1.hours', ['9:00 AM – 12:00 PM'])
            ->where('preview.3.isOverride', true));
});

describe('weekly template', function (): void {
    it('replaces the whole template', function (): void {
        WeeklyShift::factory()->create(['weekday' => 5]);

        actingAsAdmin()->put('/admin/schedule/weekly', ['shifts' => [
            ['weekday' => 2, 'opens_at' => '09:00', 'closes_at' => '12:00', 'note' => ' Seniors first '],
            ['weekday' => 2, 'opens_at' => '14:00', 'closes_at' => '16:00', 'note' => ''],
        ]])->assertSessionHasNoErrors()->assertInertiaFlash('toast.message', 'Weekly schedule saved.');

        expect(WeeklyShift::orderBy('opens_at')->get(['weekday', 'opens_at', 'closes_at', 'note'])->toArray())->toBe([
            ['weekday' => 2, 'opens_at' => '09:00', 'closes_at' => '12:00', 'note' => 'Seniors first'],
            ['weekday' => 2, 'opens_at' => '14:00', 'closes_at' => '16:00', 'note' => null],
        ]);
    });

    it('accepts an empty template (closed every day)', function (): void {
        WeeklyShift::factory()->create();

        actingAsAdmin()->put('/admin/schedule/weekly', ['shifts' => []])->assertSessionHasNoErrors();

        expect(WeeklyShift::count())->toBe(0);
    });

    it('requires closing after opening', function (): void {
        actingAsAdmin()->put('/admin/schedule/weekly', ['shifts' => [
            ['weekday' => 1, 'opens_at' => '12:00', 'closes_at' => '09:00'],
        ]])->assertSessionHasErrors(['shifts.0.closes_at' => 'Closing time must be after opening time.']);
    });

    it('rejects overlapping shifts on the same day only', function (): void {
        actingAsAdmin()->put('/admin/schedule/weekly', ['shifts' => [
            ['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '12:00'],
            ['weekday' => 1, 'opens_at' => '11:00', 'closes_at' => '13:00'],
            ['weekday' => 2, 'opens_at' => '11:00', 'closes_at' => '13:00'],
        ]])->assertSessionHasErrors(['shifts.1.opens_at' => 'This shift overlaps another shift on the same day.'])
            ->assertSessionDoesntHaveErrors('shifts.2.opens_at');

        expect(WeeklyShift::count())->toBe(0);
    });

    it('allows back-to-back shifts', function (): void {
        actingAsAdmin()->put('/admin/schedule/weekly', ['shifts' => [
            ['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '12:00'],
            ['weekday' => 1, 'opens_at' => '12:00', 'closes_at' => '13:00'],
        ]])->assertSessionHasNoErrors();
    });

    it('validates time format and weekday', function (): void {
        actingAsAdmin()->put('/admin/schedule/weekly', ['shifts' => [
            ['weekday' => 9, 'opens_at' => '9am', 'closes_at' => '25:00'],
        ]])->assertSessionHasErrors(['shifts.0.weekday', 'shifts.0.opens_at', 'shifts.0.closes_at']);
    });
});

describe('special dates', function (): void {
    it('closes a date', function (): void {
        actingAsAdmin()->post('/admin/schedule/overrides', [
            'date' => '2026-12-24', 'is_closed' => true, 'note' => 'Christmas Eve',
        ])->assertSessionHasNoErrors()->assertInertiaFlash('toast.message', 'Saved special hours for Thu, Dec 24.');

        expect(ScheduleOverride::sole())
            ->is_closed->toBeTrue()
            ->note->toBe('Christmas Eve');
    });

    it('sets special hours', function (): void {
        actingAsAdmin()->post('/admin/schedule/overrides', [
            'date' => '2026-12-26', 'is_closed' => false,
            'shifts' => [['opens_at' => '10:00', 'closes_at' => '14:00']],
        ])->assertSessionHasNoErrors();

        expect(ScheduleOverride::sole()->shifts->pluck('opens_at')->all())->toBe(['10:00']);
    });

    it('updates an existing date instead of duplicating it', function (): void {
        actingAsAdmin()->post('/admin/schedule/overrides', [
            'date' => '2026-12-26', 'is_closed' => false, 'shifts' => [['opens_at' => '10:00', 'closes_at' => '14:00']],
        ]);
        actingAsAdmin()->post('/admin/schedule/overrides', ['date' => '2026-12-26', 'is_closed' => true]);

        expect(ScheduleOverride::count())->toBe(1)
            ->and(ScheduleOverride::sole()->is_closed)->toBeTrue()
            ->and(ScheduleOverride::sole()->shifts)->toHaveCount(0);
    });

    it('rejects past dates (in the pantry timezone)', function (): void {
        actingAsAdmin()->post('/admin/schedule/overrides', ['date' => '2026-12-20', 'is_closed' => true])
            ->assertSessionHasErrors(['date' => 'Choose today or a future date.']);

        actingAsAdmin()->post('/admin/schedule/overrides', ['date' => '2026-12-21', 'is_closed' => true])
            ->assertSessionHasNoErrors();
    });

    it('requires at least one shift for special hours', function (): void {
        actingAsAdmin()->post('/admin/schedule/overrides', ['date' => '2026-12-26', 'is_closed' => false, 'shifts' => []])
            ->assertSessionHasErrors('shifts');
    });

    it('rejects overlapping special shifts', function (): void {
        actingAsAdmin()->post('/admin/schedule/overrides', [
            'date' => '2026-12-26', 'is_closed' => false,
            'shifts' => [['opens_at' => '10:00', 'closes_at' => '14:00'], ['opens_at' => '13:00', 'closes_at' => '15:00']],
        ])->assertSessionHasErrors('shifts.1.opens_at');
    });

    it('removes a special date', function (): void {
        $override = ScheduleOverride::create(['date' => '2026-12-24', 'is_closed' => true]);

        actingAsAdmin()->delete("/admin/schedule/overrides/{$override->id}")
            ->assertInertiaFlash('toast.message', 'Removed the special hours for Thu, Dec 24. The weekly schedule applies again.');

        expect(ScheduleOverride::count())->toBe(0);
    });
});

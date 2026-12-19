<?php

declare(strict_types=1);

use App\Models\ListItem;
use App\Models\Setting;
use App\Models\WeeklyShift;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

it('shows the current status and list counts', function (): void {
    Setting::put('timezone', 'America/New_York');
    WeeklyShift::factory()->create(['weekday' => 2, 'opens_at' => '09:00', 'closes_at' => '12:00']);
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00', 'America/New_York'));
    ListItem::factory()->need()->count(2)->create();
    ListItem::factory()->need()->inactive()->create();
    ListItem::factory()->dontNeed()->create();

    actingAsAdmin()->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Dashboard')
        ->where('status.isOpen', true)
        ->where('status.detail', 'Closes at 12:00 PM')
        ->where('counts', ['need' => 2, 'dontNeed' => 1, 'products' => 4])
        ->where('announcement', null));
});

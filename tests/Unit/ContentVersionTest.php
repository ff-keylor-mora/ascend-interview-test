<?php

declare(strict_types=1);

use App\Models\ListItem;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Schedule\ScheduleService;
use Carbon\CarbonImmutable;

it('starts at zero and counts up', function (): void {
    expect(Setting::contentVersion())->toBe(0);

    Setting::bumpContentVersion();
    Setting::bumpContentVersion();

    expect(Setting::contentVersion())->toBe(2);
});

it('changes whenever public content changes', function (Closure $change): void {
    $before = Setting::contentVersion();

    $change();

    expect(Setting::contentVersion())->toBeGreaterThan($before);
})->with([
    'product added' => [fn () => Product::factory()->create()],
    'list item hidden' => [function (): void {
        $item = ListItem::factory()->create();
        $item->update(['is_active' => false]);
    }],
    'setting saved' => [fn () => Setting::put('phone', '555')],
    'weekly schedule cleared (bulk delete)' => [fn () => app(ScheduleService::class)->saveWeekly([])],
    'special date saved' => [fn () => app(ScheduleService::class)->saveOverride(CarbonImmutable::parse('2026-12-24'), true, null, [])],
]);

it('changes when a product is deleted through the admin (cascade removes its list item)', function (): void {
    $item = ListItem::factory()->create();
    $before = Setting::contentVersion();

    actingAsAdmin()->delete("/admin/products/{$item->product_id}");

    expect(Setting::contentVersion())->toBeGreaterThan($before);
});

it('records when content last changed', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00:00', 'UTC'));
    Product::factory()->create();

    expect(Setting::contentUpdatedAt()?->toDateTimeString())->toBe('2026-12-22 10:00:00');
});

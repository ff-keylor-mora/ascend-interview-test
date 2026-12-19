<?php

declare(strict_types=1);

use App\Models\ListItem;
use App\Models\Product;
use App\Models\WeeklyShift;
use Database\Seeders\DatabaseSeeder;

it('seeds demo data and can run twice', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Product::count())->toBe(27)
        ->and(ListItem::count())->toBe(17)
        ->and(WeeklyShift::count())->toBe(4);

    $this->get('/')->assertOk()->assertSee('Hope Community Food Pantry')->assertSee('Peanut butter');
});

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ListItem;
use App\Models\Product;
use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WeeklyShift;
use App\Services\PantrySettings;
use App\Support\PantryList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Realistic demo content so the app looks alive right after `make setup`.
 * Safe to run more than once.
 */
class DemoSeeder extends Seeder
{
    private const NEED = [
        'Canned tuna', 'Peanut butter', 'Rice', 'Pasta', 'Pasta sauce', 'Canned beans',
        'Cereal', 'Baby formula', 'Diapers (size 4 and 5)', 'Cooking oil', 'Toothpaste', 'Shampoo',
    ];

    private const DONT_NEED = [
        'Expired food', 'Home-canned food', 'Opened packages', 'Glass jars', 'Alcohol',
    ];

    private const OTHER = [
        'Canned vegetables', 'Canned fruit', 'Oatmeal', 'Flour', 'Sugar', 'Coffee',
        'Soap', 'Toilet paper', 'Feminine hygiene products', 'Shelf-stable milk',
    ];

    public function run(PantrySettings $settings): void
    {
        $settings->save([
            'pantry_name' => 'Hope Community Food Pantry',
            'address' => "123 Main Street\nSpringfield",
            'phone' => '(555) 010-2030',
            'map_url' => 'https://www.openstreetmap.org/',
            'timezone' => (string) config('pantry.timezone'),
            'announcement_text' => 'Holiday food drive: we are collecting turkeys and canned goods all December. Thank you!',
            'announcement_enabled' => true,
        ]);

        foreach ([...self::NEED, ...self::DONT_NEED, ...self::OTHER] as $name) {
            Product::findByName($name) ?? Product::create(['name' => $name]);
        }

        foreach ([PantryList::Need->value => self::NEED, PantryList::DontNeed->value => self::DONT_NEED] as $list => $names) {
            foreach ($names as $name) {
                $product = Product::findByName($name);
                if ($product !== null) {
                    ListItem::query()->updateOrCreate(['product_id' => $product->id], ['list' => $list, 'is_active' => true]);
                }
            }
        }

        if (WeeklyShift::query()->doesntExist()) {
            // Tuesday & Thursday mornings + Thursday evening, Saturday morning.
            foreach ([
                [2, '09:00', '12:00', null],
                [4, '09:00', '12:00', null],
                [4, '17:00', '19:00', 'Evening shift for working families'],
                [6, '10:00', '13:00', null],
            ] as [$weekday, $opens, $closes, $note]) {
                WeeklyShift::create(['weekday' => $weekday, 'opens_at' => $opens, 'closes_at' => $closes, 'note' => $note]);
            }
        }

        // One special date in the coming week so the feature is visible.
        $date = CarbonImmutable::now(Setting::timezone())->addDays(3)->toDateString();
        if (ScheduleOverride::query()->whereDate('date', $date)->doesntExist()) {
            ScheduleOverride::create(['date' => $date, 'is_closed' => true, 'note' => 'Closed for volunteer training']);
        }
    }
}

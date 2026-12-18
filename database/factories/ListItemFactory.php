<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ListItem;
use App\Models\Product;
use App\Support\PantryList;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ListItem>
 */
class ListItemFactory extends Factory
{
    protected $model = ListItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'list' => PantryList::Need,
            'is_active' => true,
        ];
    }

    public function need(): static
    {
        return $this->state(['list' => PantryList::Need]);
    }

    public function dontNeed(): static
    {
        return $this->state(['list' => PantryList::DontNeed]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}

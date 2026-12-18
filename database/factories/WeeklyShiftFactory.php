<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\WeeklyShift;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeeklyShift>
 */
class WeeklyShiftFactory extends Factory
{
    protected $model = WeeklyShift::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '12:00', 'note' => null];
    }
}

<?php

namespace Database\Factories;

use App\Models\Number;
use App\Models\NumberRange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Number>
 */
class NumberFactory extends Factory
{
    protected $model = Number::class;

    public function definition(): array
    {
        return [
            'range_id' => NumberRange::factory(),
            'msisdn' => fake()->unique()->numerify('############'),
            'status' => 'free',
            'agent_payout' => 0,
            'daily_count' => 0,
            'weekly_count' => 0,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\NumberRange;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NumberRange>
 */
class NumberRangeFactory extends Factory
{
    protected $model = NumberRange::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'country_code' => fake()->randomElement(['PK', 'GB', 'US', 'AE', 'IN']),
            'country_name' => fake()->country(),
            'operator' => fake()->randomElement(['Zong', 'Jazz', 'Telenor', 'Ufone']),
            'prefix' => fake()->numerify('###'),
            'currency' => 'USD',
            'billing_cycle' => 'weekly',
            'provider_rate' => fake()->randomFloat(4, 0, 0.5),
            'rate_1_1' => fake()->randomFloat(4, 0, 1),
            'rate_7_1' => fake()->randomFloat(4, 0, 1),
            'rate_7_7' => fake()->randomFloat(4, 0, 1),
            'rate_15_15' => fake()->randomFloat(4, 0, 1),
            'rate_15_30' => fake()->randomFloat(4, 0, 1),
            'rate_30_15' => fake()->randomFloat(4, 0, 1),
            'rate_30_30' => fake()->randomFloat(4, 0, 1),
            'rate_30_45' => fake()->randomFloat(4, 0, 1),
            'rate_30_60' => fake()->randomFloat(4, 0, 1),
            'daily_limit' => fake()->numberBetween(10, 100),
            'weekly_limit' => fake()->numberBetween(50, 500),
            'test_number_count' => 3,
            'memo' => fake()->optional()->sentence(),
            'active' => true,
            'created_by' => User::factory()->admin(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\User;
use App\Support\AccountContext;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'parent_id' => null,
            'role' => AccountContext::ROLE_AGENT,
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'name' => fake()->name(),
            'company' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('###########'),
            'country' => fake()->randomElement(['PK', 'GB', 'US', 'AE']),
            'currency' => 'USD',
            'status' => 'active',
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => AccountContext::ROLE_ADMIN,
            'parent_id' => null,
        ]);
    }

    public function manager(?User $parent = null): static
    {
        return $this->state(fn () => [
            'role' => AccountContext::ROLE_MANAGER,
            'parent_id' => $parent?->getKey(),
        ]);
    }

    public function agent(?User $parent = null): static
    {
        return $this->state(fn () => [
            'role' => AccountContext::ROLE_AGENT,
            'parent_id' => $parent?->getKey(),
        ]);
    }

    public function client(?User $parent = null): static
    {
        return $this->state(fn () => [
            'role' => AccountContext::ROLE_CLIENT,
            'parent_id' => $parent?->getKey(),
        ]);
    }

    /** Test accounts validate delivery and have no parent. */
    public function test(): static
    {
        return $this->state(fn () => [
            'role' => AccountContext::ROLE_TEST,
            'parent_id' => null,
        ]);
    }

    public function disabled(): static
    {
        return $this->state(fn () => ['status' => 'disabled']);
    }
}

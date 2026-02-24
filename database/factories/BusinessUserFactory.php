<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\BusinessUser>
 */
final class BusinessUserFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $lastActiveAt = fake()->boolean(80)
            ? fake()->dateTimeBetween('-90 days', 'now')
            : null;

        return [
            'account_id' => Business::factory(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'role' => fake()->randomElement(['admin', 'member', 'member', 'member', 'viewer']),
            'last_active_at' => $lastActiveAt,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'admin',
            'last_active_at' => fake()->dateTimeBetween('-14 days', 'now'),
        ]);
    }

    public function member(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'member',
        ]);
    }

    public function viewer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'viewer',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'last_active_at' => null,
        ]);
    }
}

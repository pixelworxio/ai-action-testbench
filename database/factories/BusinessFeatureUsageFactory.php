<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\BusinessFeatureUsage>
 */
final class BusinessFeatureUsageFactory extends Factory
{
    /** @var string[] */
    private static array $features = [
        'reporting', 'invoicing', 'api_calls', 'exports', 'document_generation',
    ];

    /** @var string[] */
    private static array $metrics = ['sessions', 'completions', 'volume'];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'account_id' => Business::factory(),
            'feature' => fake()->randomElement(self::$features),
            'metric' => fake()->randomElement(self::$metrics),
            'value' => fake()->randomFloat(2, 1, 500),
            'period' => fake()->dateTimeBetween('-12 months', 'now')->format('Y-m'),
        ];
    }
}

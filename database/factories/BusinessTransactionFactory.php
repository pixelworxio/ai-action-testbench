<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\BusinessTransaction>
 */
final class BusinessTransactionFactory extends Factory
{
    /** @var string[] */
    private static array $purchaseDescriptions = [
        'Monthly subscription fee', 'Annual plan renewal', 'Add-on module purchase',
        'Extra seat license', 'API access tier upgrade', 'Premium support package',
        'Data export bundle', 'Consulting hours', 'Onboarding service',
    ];

    /** @var string[] */
    private static array $refundDescriptions = [
        'Duplicate charge refund', 'Service credit — downtime', 'Partial refund — unused seats',
        'Refund — cancelled add-on', 'Billing error correction',
    ];

    /** @var string[] */
    private static array $payoutDescriptions = [
        'Revenue share payout', 'Affiliate commission', 'Partner referral payout', 'Cashback credit',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $type = fake()->randomElement(['purchase', 'purchase', 'purchase', 'refund', 'payout']);

        return [
            'account_id' => Business::factory(),
            'type' => $type,
            'amount' => $this->amountForType($type),
            'description' => $this->descriptionForType($type),
            'transacted_at' => fake()->dateTimeBetween('-12 months', 'now'),
        ];
    }

    public function purchase(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => 'purchase',
            'amount' => fake()->randomFloat(2, 99, 2500),
            'description' => fake()->randomElement(self::$purchaseDescriptions),
        ]);
    }

    public function refund(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => 'refund',
            'amount' => fake()->randomFloat(2, 25, 500),
            'description' => fake()->randomElement(self::$refundDescriptions),
        ]);
    }

    public function payout(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => 'payout',
            'amount' => fake()->randomFloat(2, 50, 800),
            'description' => fake()->randomElement(self::$payoutDescriptions),
        ]);
    }

    private function amountForType(string $type): float
    {
        return match ($type) {
            'refund' => fake()->randomFloat(2, 25, 500),
            'payout' => fake()->randomFloat(2, 50, 800),
            default => fake()->randomFloat(2, 99, 2500),
        };
    }

    private function descriptionForType(string $type): string
    {
        return match ($type) {
            'refund' => fake()->randomElement(self::$refundDescriptions),
            'payout' => fake()->randomElement(self::$payoutDescriptions),
            default => fake()->randomElement(self::$purchaseDescriptions),
        };
    }
}

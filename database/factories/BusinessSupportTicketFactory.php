<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\BusinessSupportTicket>
 */
final class BusinessSupportTicketFactory extends Factory
{
    /** @var string[] */
    private static array $subjects = [
        'Cannot generate reports for last quarter',
        'Invoice PDF download is broken',
        'API rate limit hit unexpectedly',
        'Export feature returns empty file',
        'Document generation fails for large batches',
        'Billing discrepancy — overcharged last month',
        'User cannot log in after password reset',
        'Feature not working as documented',
        'Integration with third-party tool failing',
        'Dashboard metrics appear incorrect',
        'Email notifications not being received',
        'Data export format has changed without notice',
        'Account suspension notice received incorrectly',
        'Cannot add new team members',
        'Two-factor authentication not working',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $createdAt = fake()->dateTimeBetween('-12 months', 'now');
        $status = fake()->randomElement(['open', 'open', 'resolved', 'resolved', 'resolved', 'escalated']);
        $resolvedAt = $status === 'resolved'
            ? fake()->dateTimeBetween($createdAt, 'now')
            : null;

        return [
            'account_id' => Business::factory(),
            'subject' => fake()->randomElement(self::$subjects),
            'status' => $status,
            'sentiment' => fake()->randomElement(['positive', 'positive', 'neutral', 'neutral', 'neutral', 'negative', null]),
            'created_at' => $createdAt,
            'resolved_at' => $resolvedAt,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'open',
            'resolved_at' => null,
        ]);
    }

    public function resolved(): static
    {
        return $this->state(function (array $attributes): array {
            $createdAt = $attributes['created_at'] ?? now()->subDays(7);

            return [
                'status' => 'resolved',
                'resolved_at' => fake()->dateTimeBetween($createdAt, 'now'),
                'sentiment' => fake()->randomElement(['positive', 'neutral']),
            ];
        });
    }

    public function escalated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'escalated',
            'sentiment' => 'negative',
            'resolved_at' => null,
        ]);
    }

    public function negative(): static
    {
        return $this->state(fn (array $attributes): array => [
            'sentiment' => 'negative',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Subscription>
 */
class SubscriptionFactory extends Factory
{
    /** @var array<string> */
    private static array $companyAdjectives = [
        'Apex', 'Atlas', 'Bright', 'Cascade', 'Cedar', 'Cobalt', 'Crest',
        'Drift', 'Ember', 'Field', 'Forge', 'Granite', 'Harbor', 'Harrow',
        'Iron', 'Juniper', 'Kendrick', 'Lakeview', 'Lime', 'Maple',
        'Meridian', 'Nova', 'Onyx', 'Orbit', 'Pinnacle', 'Prism',
        'Ridge', 'River', 'Signal', 'Slate', 'Summit', 'Terra',
        'Thunder', 'Timber', 'Vantage', 'Vector', 'Vista', 'Volt',
    ];

    /** @var array<string> */
    private static array $companyNouns = [
        'Analytics', 'Cloud', 'Data', 'Digital', 'Dynamics', 'Edge',
        'Finance', 'Group', 'Hub', 'Insights', 'Labs', 'Logic',
        'Media', 'Networks', 'Ops', 'Payments', 'Research',
        'Solutions', 'Systems', 'Technologies', 'Ventures', 'Works',
    ];

    /**
     * Weighted pool: starter 40%, growth 40%, enterprise 20%.
     *
     * @var array<string>
     */
    private static array $planPool = [
        'starter', 'starter', 'starter', 'starter',
        'growth', 'growth', 'growth', 'growth',
        'enterprise', 'enterprise',
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $plan = fake()->randomElement(self::$planPool);

        return [
            'company_name' => $this->companyName(),
            'plan' => $plan,
            'seats' => $this->seatsForPlan($plan),
            'mrr' => $this->mrrForPlan($plan),
            'days_since_last_login' => fake()->numberBetween(1, 90),
            'open_support_tickets' => fake()->numberBetween(0, 6),
            'has_overdue_invoice' => fake()->boolean(20),
            'months_subscribed' => fake()->numberBetween(1, 36),
            'ai_risk_assessment' => null,
            'ai_risk_assessed_at' => null,
        ];
    }

    // ---------------------------------------------------------------------------
    // Risk-level states
    // ---------------------------------------------------------------------------

    /** Low churn risk: active, no issues, long tenure. */
    public function lowRisk(): static
    {
        return $this->state(function (array $attributes) {
            $score = fake()->numberBetween(5, 25);

            return [
                'days_since_last_login' => fake()->numberBetween(1, 7),
                'open_support_tickets' => 0,
                'has_overdue_invoice' => false,
                'months_subscribed' => fake()->numberBetween(12, 36),
                'ai_risk_assessment' => $this->assessment($score, 'low'),
                'ai_risk_assessed_at' => fake()->dateTimeBetween('-30 days', 'now'),
            ];
        });
    }

    /** Medium churn risk: some engagement drop and one or two issues. */
    public function mediumRisk(): static
    {
        return $this->state(function (array $attributes) {
            $score = fake()->numberBetween(30, 59);

            return [
                'days_since_last_login' => fake()->numberBetween(14, 30),
                'open_support_tickets' => fake()->numberBetween(1, 2),
                'has_overdue_invoice' => fake()->boolean(30),
                'months_subscribed' => fake()->numberBetween(6, 18),
                'ai_risk_assessment' => $this->assessment($score, 'medium'),
                'ai_risk_assessed_at' => fake()->dateTimeBetween('-30 days', 'now'),
            ];
        });
    }

    /** High churn risk: significant disengagement and billing problems. */
    public function highRisk(): static
    {
        return $this->state(function (array $attributes) {
            $score = fake()->numberBetween(60, 84);

            return [
                'days_since_last_login' => fake()->numberBetween(31, 60),
                'open_support_tickets' => fake()->numberBetween(3, 5),
                'has_overdue_invoice' => fake()->boolean(70),
                'months_subscribed' => fake()->numberBetween(3, 12),
                'ai_risk_assessment' => $this->assessment($score, 'high'),
                'ai_risk_assessed_at' => fake()->dateTimeBetween('-30 days', 'now'),
            ];
        });
    }

    /** Critical churn risk: almost certainly churning without intervention. */
    public function criticalRisk(): static
    {
        return $this->state(function (array $attributes) {
            $score = fake()->numberBetween(85, 99);

            return [
                'days_since_last_login' => fake()->numberBetween(61, 90),
                'open_support_tickets' => fake()->numberBetween(4, 6),
                'has_overdue_invoice' => true,
                'months_subscribed' => fake()->numberBetween(1, 6),
                'ai_risk_assessment' => $this->assessment($score, 'critical'),
                'ai_risk_assessed_at' => fake()->dateTimeBetween('-30 days', 'now'),
            ];
        });
    }

    /** Plan states. */
    public function starter(): static
    {
        return $this->state([
            'plan' => 'starter',
            'seats' => fake()->numberBetween(1, 10),
            'mrr' => fake()->randomFloat(2, 99, 299),
        ]);
    }

    public function growth(): static
    {
        return $this->state([
            'plan' => 'growth',
            'seats' => fake()->numberBetween(5, 30),
            'mrr' => fake()->randomFloat(2, 299, 1200),
        ]);
    }

    public function enterprise(): static
    {
        return $this->state([
            'plan' => 'enterprise',
            'seats' => fake()->numberBetween(25, 150),
            'mrr' => fake()->randomFloat(2, 1500, 6000),
        ]);
    }

    // ---------------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------------

    private function companyName(): string
    {
        return fake()->unique()->randomElement(self::$companyAdjectives)
            .' '
            .fake()->randomElement(self::$companyNouns);
    }

    private function seatsForPlan(string $plan): int
    {
        return match ($plan) {
            'enterprise' => fake()->numberBetween(25, 150),
            'growth' => fake()->numberBetween(5, 30),
            default => fake()->numberBetween(1, 10),
        };
    }

    private function mrrForPlan(string $plan): float
    {
        return match ($plan) {
            'enterprise' => fake()->randomFloat(2, 1500, 6000),
            'growth' => fake()->randomFloat(2, 299, 1200),
            default => fake()->randomFloat(2, 99, 299),
        };
    }

    /**
     * Build a realistic AI risk assessment payload for the given score and level.
     *
     * @return array{
     *   risk_score: int,
     *   risk_level: string,
     *   recommended_action: string,
     *   rationale: string,
     *   top_churn_signals: array<string>
     * }
     */
    private function assessment(int $score, string $level): array
    {
        $action = match ($level) {
            'low' => 'monitor',
            'medium' => 'outreach',
            'high' => 'escalate',
            'critical' => 'offer_discount',
            default => 'monitor',
        };

        $rationales = match ($level) {
            'low' => [
                'Account is highly active with recent logins, no open tickets, and a clean billing history. Long tenure suggests strong product fit.',
                'Two years of continuous subscription with very recent login activity and zero support friction indicates a satisfied, stable customer.',
                'Usage metrics are healthy across all dimensions. No intervention required at this time.',
            ],
            'medium' => [
                'Login frequency has declined recently and there is an open support ticket. Proactive check-in recommended to ensure product is meeting needs.',
                'Combination of reduced login activity and an outstanding billing issue warrants attention. Account is still within a recoverable range.',
                'Engagement is tapering slightly. A brief check-in call could surface any concerns before they escalate.',
            ],
            'high' => [
                'Extended login gap combined with multiple open tickets and an overdue invoice indicates significant disengagement. Immediate escalation recommended.',
                'A high-value account showing severe disengagement. Urgent intervention is required to prevent churn.',
                'Several compounding risk factors detected. Account manager should reach out this week with a structured success plan.',
            ],
            'critical' => [
                'Extremely short tenure, no recent login activity, multiple unresolved tickets, and overdue invoice. Account is likely to churn without immediate personal intervention and a retention offer.',
                'All major churn signals are present simultaneously. A discount offer combined with a dedicated onboarding review is the recommended path.',
                'Critical disengagement across all dimensions. Executive escalation and a retention package are needed immediately.',
            ],
            default => ['Risk assessment inconclusive. Manual review recommended.'],
        };

        return [
            'risk_score' => $score,
            'risk_level' => $level,
            'recommended_action' => $action,
            'rationale' => fake()->randomElement($rationales),
            'top_churn_signals' => $this->churnSignalsFor($level),
        ];
    }

    /**
     * @return array<string>
     */
    private function churnSignalsFor(string $level): array
    {
        $all = [
            'low' => [],
            'medium' => [
                '14–30 days since last login',
                '1–2 open support tickets unresolved',
                'Overdue invoice outstanding',
                'Below-average seat utilisation',
            ],
            'high' => [
                '30–60 days since last login',
                '3–5 open support tickets',
                'Overdue invoice outstanding',
                'High MRR at risk',
                'Low feature adoption rate',
            ],
            'critical' => [
                '60+ days since last login',
                '4–6 open support tickets',
                'Overdue invoice outstanding',
                'Very short tenure — low switching cost',
                'No onboarding completed',
                'Multiple billing failures',
            ],
        ];

        $pool = $all[$level] ?? [];

        return fake()->randomElements($pool, min(count($pool), fake()->numberBetween(2, 4)));
    }
}

<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BusinessApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Business>
 */
final class BusinessFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'business_application_id' => BusinessApplication::factory(),
            'status' => 'pending',
            'ai_due_diligence' => null,
            'ai_business_validation' => null,
            'ai_kyc_assessment' => null,
            'ai_usage_analysis' => null,
            'ai_usage_analyzed_at' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    /** Business has completed due diligence — status moves to reviewing. */
    public function withDueDiligence(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'reviewing',
            'ai_due_diligence' => $this->dueDiligencePayload(),
        ]);
    }

    /** Business has completed due diligence and business validation. */
    public function withBusinessValidation(): static
    {
        return $this->withDueDiligence()->state(fn (array $attributes): array => [
            'ai_business_validation' => $this->businessValidationPayload(),
        ]);
    }

    /** Business has completed all three KYC actions. */
    public function withKycAssessment(string $riskLevel = 'medium'): static
    {
        return $this->withBusinessValidation()->state(fn (array $attributes): array => [
            'ai_kyc_assessment' => $this->kycAssessmentPayload($riskLevel),
        ]);
    }

    /** Approved account — all four actions complete, decision made. */
    public function approved(): static
    {
        return $this->withKycAssessment('low')
            ->withUsageAnalysis()
            ->state(fn (array $attributes): array => [
                'status' => 'approved',
                'reviewed_by' => fake()->name(),
                'reviewed_at' => fake()->dateTimeBetween('-60 days', '-1 day'),
            ]);
    }

    /** Flagged account — only due diligence complete. */
    public function flagged(): static
    {
        return $this->withDueDiligence()->state(fn (array $attributes): array => [
            'status' => 'flagged',
            'reviewed_by' => fake()->name(),
            'reviewed_at' => fake()->dateTimeBetween('-30 days', '-1 day'),
        ]);
    }

    /** Rejected account — all three KYC actions complete. */
    public function rejected(): static
    {
        return $this->withKycAssessment('high')
            ->state(fn (array $attributes): array => [
                'status' => 'rejected',
                'reviewed_by' => fake()->name(),
                'reviewed_at' => fake()->dateTimeBetween('-14 days', '-1 day'),
            ]);
    }

    /** Reviewing — action 1 only. */
    public function reviewingAction1(): static
    {
        return $this->withDueDiligence();
    }

    /** Reviewing — actions 1 & 2. */
    public function reviewingAction2(): static
    {
        return $this->withBusinessValidation();
    }

    /** Reviewing — actions 1, 2 & 3. */
    public function reviewingAction3(): static
    {
        return $this->withKycAssessment('medium');
    }

    /** Pending — due diligence job failed. */
    public function pendingFailure(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'pending',
            'ai_due_diligence' => null,
        ]);
    }

    /** Add usage analysis to existing state. */
    public function withUsageAnalysis(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ai_usage_analysis' => $this->usageAnalysisPayload(),
            'ai_usage_analyzed_at' => fake()->dateTimeBetween('-7 days', 'now'),
        ]);
    }

    /** @return array<string, mixed> */
    private function dueDiligencePayload(): array
    {
        $score = fake()->numberBetween(60, 95);
        $priority = match (true) {
            $score >= 85 => 'standard',
            $score >= 70 => 'elevated',
            default => 'urgent',
        };

        return [
            'business_legitimacy_indicators' => fake()->randomElements([
                'Company name matches registration format',
                'Industry is commonly serviced',
                'Physical address appears valid',
                'Contact email domain matches company name',
                'Insurance provider is reputable',
                'Business license number format is valid',
                'Website appears operational',
            ], fake()->numberBetween(2, 5)),
            'identity_consistency_score' => round(fake()->randomFloat(2, 0.5, 0.98), 2),
            'web_presence_summary' => fake()->randomElement([
                'Company has an active website with professional content and social media presence.',
                'Website was not provided; no web presence could be verified.',
                'Limited web presence detected; social profiles are sparse.',
                'Strong web presence with customer reviews and media mentions.',
            ]),
            'immediate_red_flags' => fake()->boolean(30) ? [
                fake()->randomElement([
                    'DBA name differs significantly from company name without explanation',
                    'Contact DOB indicates applicant is under 30 — verify authority',
                    'Address matches a virtual office provider',
                ]),
            ] : [],
            'completeness_score' => $score,
            'inconsistencies' => fake()->boolean(25) ? [
                fake()->randomElement([
                    'Insurance provider name does not match industry standard carriers',
                    'Phone area code does not match stated address region',
                ]),
            ] : [],
            'recommended_priority' => $priority,
        ];
    }

    /** @return array<string, mixed> */
    private function businessValidationPayload(): array
    {
        return [
            'license_signals' => [
                'present' => fake()->boolean(70),
                'confidence' => round(fake()->randomFloat(2, 0.55, 0.92), 2),
                'notes' => fake()->randomElement([
                    'License number format is consistent with the stated state.',
                    'No license number provided; cannot verify.',
                    'License format matches industry requirements.',
                ]),
            ],
            'insurance_signals' => [
                'present' => fake()->boolean(60),
                'confidence' => round(fake()->randomFloat(2, 0.5, 0.88), 2),
                'notes' => fake()->randomElement([
                    'Insurance provider is a recognized national carrier.',
                    'Insurance provider not provided.',
                    'Provider name is valid but coverage type unspecified.',
                ]),
            ],
            'dba_consistency' => [
                'consistent' => fake()->boolean(80),
                'notes' => 'DBA and company name are distinct and plausible for the stated industry.',
            ],
            'name_website_alignment' => [
                'aligned' => fake()->boolean(75),
                'confidence' => round(fake()->randomFloat(2, 0.5, 0.95), 2),
                'notes' => fake()->randomElement([
                    'Domain name is closely aligned with company name.',
                    'No website provided; alignment cannot be assessed.',
                    'Website content is consistent with stated industry.',
                ]),
            ],
            'industry_alignment' => [
                'aligned' => fake()->boolean(85),
                'confidence' => round(fake()->randomFloat(2, 0.6, 0.95), 2),
                'notes' => 'Stated industry is consistent with contact profile and business description.',
            ],
            'years_in_operation_estimate' => fake()->randomElement(['Under 1 year', '1–3 years', '3–7 years', '7+ years']),
            'negative_public_signals' => fake()->boolean(20) ? [
                fake()->randomElement([
                    'One negative review mentioning billing disputes',
                    'Social media posts suggest customer service issues',
                ]),
            ] : [],
            'customer_sentiment_indicators' => [
                fake()->randomElement(['Mostly positive reviews on third-party platforms', 'Neutral sentiment detected', 'No public reviews found']),
            ],
            'findings' => [
                ['label' => 'Business License', 'status' => fake()->randomElement(['pass', 'warn', 'fail']), 'confidence' => round(fake()->randomFloat(2, 0.55, 0.95), 2)],
                ['label' => 'Insurance Coverage', 'status' => fake()->randomElement(['pass', 'warn']), 'confidence' => round(fake()->randomFloat(2, 0.5, 0.9), 2)],
                ['label' => 'Website Alignment', 'status' => fake()->randomElement(['pass', 'warn', 'fail']), 'confidence' => round(fake()->randomFloat(2, 0.5, 0.95), 2)],
                ['label' => 'Industry Alignment', 'status' => 'pass', 'confidence' => round(fake()->randomFloat(2, 0.7, 0.98), 2)],
                ['label' => 'DBA Consistency', 'status' => fake()->randomElement(['pass', 'warn']), 'confidence' => round(fake()->randomFloat(2, 0.65, 0.95), 2)],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function kycAssessmentPayload(string $riskLevel = 'medium'): array
    {
        $score = match ($riskLevel) {
            'low' => fake()->numberBetween(5, 30),
            'medium' => fake()->numberBetween(31, 59),
            'high' => fake()->numberBetween(60, 84),
            'critical' => fake()->numberBetween(85, 99),
            default => fake()->numberBetween(31, 59),
        };

        $action = match ($riskLevel) {
            'low' => 'approve',
            'medium' => 'manual_review',
            'high', 'critical' => 'reject',
            default => 'manual_review',
        };

        $signals = [
            'low' => [
                ['signal' => 'Complete application submitted', 'severity' => 'low'],
                ['signal' => 'Identity consistency score is high', 'severity' => 'low'],
            ],
            'medium' => [
                ['signal' => 'License number not verified externally', 'severity' => 'medium'],
                ['signal' => 'Limited web presence', 'severity' => 'low'],
                ['signal' => 'Insurance provider unspecified', 'severity' => 'medium'],
            ],
            'high' => [
                ['signal' => 'Business license not provided', 'severity' => 'high'],
                ['signal' => 'Multiple application inconsistencies detected', 'severity' => 'high'],
                ['signal' => 'Negative public signals present', 'severity' => 'medium'],
            ],
            'critical' => [
                ['signal' => 'No verifiable business presence', 'severity' => 'high'],
                ['signal' => 'Contact details do not match industry registration', 'severity' => 'high'],
                ['signal' => 'Multiple red flags from due diligence', 'severity' => 'high'],
                ['signal' => 'Insurance and license both absent', 'severity' => 'high'],
            ],
        ];

        $memos = [
            'low' => 'Application presents a strong legitimacy profile. Due diligence findings indicate consistent identity signals and a complete submission. Business validation confirms license and insurance are present with high confidence. Recommended for immediate approval.',
            'medium' => 'Application requires manual review before a final decision can be made. Due diligence identified minor inconsistencies in the application completeness. Business validation found license signals at moderate confidence. Additional documentation is recommended: a copy of the business license and proof of insurance.',
            'high' => 'Application presents elevated risk indicators. Due diligence flagged immediate red flags including application inconsistencies. Business validation found license signals failed verification. The cumulative weight of these findings does not support approval at this time.',
            'critical' => 'Application is not suitable for onboarding based on current information. Multiple critical risk signals were identified across both due diligence and business validation phases. No verifiable business credentials could be established. Rejection is recommended.',
        ];

        return [
            'risk_score' => $score,
            'risk_level' => $riskLevel,
            'recommended_action' => $action,
            'confidence' => round(fake()->randomFloat(2, 0.7, 0.97), 2),
            'risk_signals' => $signals[$riskLevel] ?? $signals['medium'],
            'compliance_notes' => [
                'Assessment conducted per standard KYC protocol.',
                fake()->randomElement([
                    'No sanctions matches detected.',
                    'PEP screening returned no matches.',
                    'Identity consistency score meets minimum threshold.',
                    'Identity consistency score is below recommended threshold — escalate.',
                ]),
            ],
            'decision_memo' => $memos[$riskLevel] ?? $memos['medium'],
        ];
    }

    /** @return array<string, mixed> */
    private function usageAnalysisPayload(): array
    {
        $current = round(fake()->randomFloat(2, 800, 12000), 2);
        $previous = round(fake()->randomFloat(2, 600, 10000), 2);
        $changePct = round((($current - $previous) / max($previous, 1)) * 100, 2);

        return [
            'active_users' => fake()->numberBetween(1, 25),
            'engagement_summary' => fake()->randomElement([
                'Business shows consistent engagement across core features with recent login activity from multiple users.',
                'Moderate engagement with sporadic usage patterns. Two primary users account for most activity.',
                'High engagement with strong feature adoption across reporting and invoicing modules.',
            ]),
            'transaction_volume_trend' => fake()->randomElement(['growing', 'stable', 'declining']),
            'lifetime_value' => round(fake()->randomFloat(2, 500, 85000), 2),
            'period_comparison' => [
                'current' => $current,
                'previous' => $previous,
                'change_pct' => $changePct,
            ],
            'underutilized_features' => fake()->randomElements([
                'document_generation', 'exports', 'api_calls', 'reporting', 'invoicing',
            ], fake()->numberBetween(0, 3)),
            'growth_signals' => fake()->randomElements([
                'Transaction volume increased 15% month-over-month',
                'New users added in the past 30 days',
                'Feature adoption expanded to previously unused modules',
                'Support ticket resolution rate improved',
            ], fake()->numberBetween(0, 2)),
            'churn_risk_indicators' => fake()->randomElements([
                'Reporting feature usage declining for 2 consecutive months',
                'No login activity from admin user in 21 days',
                'High number of open support tickets',
            ], fake()->numberBetween(0, 2)),
            'training_opportunities' => fake()->randomElements([
                'Exports feature has never been used — onboarding session recommended',
                'API calls volume is zero — integration training may be beneficial',
                'Document generation adoption is low — feature walkthrough suggested',
            ], fake()->numberBetween(0, 2)),
            'upsell_opportunities' => fake()->randomElements([
                'Business transaction volume warrants a higher plan tier',
                'User seat utilisation is at capacity — upgrade conversation recommended',
                'API usage patterns suggest integration expansion potential',
            ], fake()->numberBetween(0, 2)),
            'summary_memo' => fake()->randomElement([
                'Business is performing well with consistent usage. A proactive check-in to discuss growth plans and feature expansion would be timely.',
                'Engagement is moderate. An onboarding review session would help drive adoption of underutilised features and reduce churn risk.',
                'Strong account health across all dimensions. Consider a strategic review to identify upsell opportunities.',
            ]),
            'analyzed_at' => now()->toIso8601String(),
        ];
    }
}

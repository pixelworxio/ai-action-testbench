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
    public function withDueDiligence(string $quality = 'clean'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'reviewing',
            'ai_due_diligence' => $this->dueDiligencePayload($quality),
        ]);
    }

    /** Business has completed due diligence and business validation. */
    public function withBusinessValidation(string $quality = 'clean'): static
    {
        return $this->withDueDiligence($quality)->state(fn (array $attributes): array => [
            'ai_business_validation' => $this->businessValidationPayload($quality),
        ]);
    }

    /** Business has completed all three KYC actions. */
    public function withKycAssessment(string $riskLevel = 'medium'): static
    {
        // Data quality cascades: low risk = clean data, high/critical = risky data.
        $quality = match ($riskLevel) {
            'low' => 'clean',
            'medium' => 'mixed',
            'high', 'critical' => 'risky',
            default => 'mixed',
        };

        return $this->withBusinessValidation($quality)->state(fn (array $attributes): array => [
            'ai_kyc_assessment' => $this->kycAssessmentPayload($riskLevel),
        ]);
    }

    /** Approved account — all four actions complete, decision made. */
    public function approved(): static
    {
        return $this->withKycAssessment('low')
            ->withUsageAnalysis('growing')
            ->state(fn (array $attributes): array => [
                'status' => 'approved',
                'reviewed_by' => fake()->name(),
                'reviewed_at' => fake()->dateTimeBetween('-60 days', '-1 day'),
            ]);
    }

    /** Flagged account — only due diligence complete, flagged for issues. */
    public function flagged(): static
    {
        return $this->withDueDiligence('risky')->state(fn (array $attributes): array => [
            'status' => 'flagged',
            'reviewed_by' => fake()->name(),
            'reviewed_at' => fake()->dateTimeBetween('-30 days', '-1 day'),
        ]);
    }

    /** Rejected account — all three KYC actions complete, high risk. */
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
        return $this->withDueDiligence('mixed');
    }

    /** Reviewing — actions 1 & 2. */
    public function reviewingAction2(): static
    {
        return $this->withBusinessValidation('mixed');
    }

    /** Reviewing — actions 1, 2 & 3. */
    public function reviewingAction3(): static
    {
        return $this->withKycAssessment('medium');
    }

    /** Pending — due diligence job failed or not yet run. */
    public function pendingFailure(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'pending',
            'ai_due_diligence' => null,
        ]);
    }

    /** Add usage analysis to existing state. */
    public function withUsageAnalysis(string $trend = 'stable'): static
    {
        return $this->state(fn (array $attributes): array => [
            'ai_usage_analysis' => $this->usageAnalysisPayload($trend),
            'ai_usage_analyzed_at' => fake()->dateTimeBetween('-7 days', 'now'),
        ]);
    }

    /**
     * Generate due diligence data consistent with the given quality level.
     *
     * - clean: high scores, no red flags, no inconsistencies
     * - mixed: moderate scores, possible minor issues
     * - risky: low scores, red flags present, inconsistencies likely
     *
     * @return array<string, mixed>
     */
    private function dueDiligencePayload(string $quality = 'clean'): array
    {
        [$scoreMin, $scoreMax] = match ($quality) {
            'clean' => [78, 96],
            'mixed' => [58, 77],
            default => [38, 57], // risky
        };
        $score = fake()->numberBetween($scoreMin, $scoreMax);
        $priority = match (true) {
            $score >= 85 => 'standard',
            $score >= 65 => 'elevated',
            default => 'urgent',
        };

        $identityScore = match ($quality) {
            'clean' => round(fake()->randomFloat(2, 0.78, 0.98), 2),
            'mixed' => round(fake()->randomFloat(2, 0.55, 0.77), 2),
            default => round(fake()->randomFloat(2, 0.30, 0.54), 2),
        };

        $redFlags = match ($quality) {
            'clean' => [],
            'mixed' => fake()->boolean(35) ? [fake()->randomElement([
                'DBA name differs significantly from company name without explanation',
                'Contact DOB indicates applicant is under 25 — verify signing authority',
            ])] : [],
            default => [
                fake()->randomElement([
                    'DBA name differs significantly from company name without explanation',
                    'Address matches a virtual office or mail-forwarding provider',
                    'Contact DOB indicates applicant may lack legal signing authority',
                ]),
                fake()->boolean(50) ? 'Phone area code does not match stated business address region' : null,
            ],
        };

        $inconsistencies = match ($quality) {
            'clean' => [],
            'mixed' => fake()->boolean(30) ? [fake()->randomElement([
                'Insurance provider name does not match industry-standard carriers',
            ])] : [],
            default => [
                'Insurance provider name does not match industry-standard carriers',
                fake()->boolean(60) ? 'Phone area code does not match stated address region' : null,
            ],
        };

        $webPresence = match ($quality) {
            'clean' => fake()->randomElement([
                'Active website with professional content, active social media, and verifiable customer reviews.',
                'Strong web presence including LinkedIn company profile, website, and media mentions.',
            ]),
            'mixed' => fake()->randomElement([
                'Website is operational but content is sparse. Social media profiles exist but are inactive.',
                'Limited web presence detected. No customer reviews found on third-party platforms.',
            ]),
            default => fake()->randomElement([
                'No website was provided and no web presence could be independently verified.',
                'Website URL was provided but appears to be parked or under construction.',
            ]),
        };

        return [
            'business_legitimacy_indicators' => fake()->randomElements(match ($quality) {
                'clean' => [
                    'Company name matches standard registration format',
                    'Physical address appears valid and verifiable',
                    'Contact email domain matches company name',
                    'Insurance provider is a recognised national carrier',
                    'Business license number format is consistent with stated jurisdiction',
                    'Website appears operational with industry-appropriate content',
                ],
                'mixed' => [
                    'Company name matches standard registration format',
                    'Physical address appears valid',
                    'Industry is commonly serviced',
                ],
                default => [
                    'Company name format is plausible',
                ],
            }, match ($quality) {
                'clean' => fake()->numberBetween(4, 6),
                'mixed' => fake()->numberBetween(2, 3),
                default => 1,
            }),
            'identity_consistency_score' => $identityScore,
            'web_presence_summary' => $webPresence,
            'immediate_red_flags' => array_values(array_filter($redFlags)),
            'completeness_score' => $score,
            'inconsistencies' => array_values(array_filter($inconsistencies)),
            'recommended_priority' => $priority,
        ];
    }

    /**
     * Generate business validation data consistent with the given quality level.
     *
     * @return array<string, mixed>
     */
    private function businessValidationPayload(string $quality = 'clean'): array
    {
        [$licensePresent, $insurancePresent] = match ($quality) {
            'clean' => [true, true],
            'mixed' => [fake()->boolean(65), fake()->boolean(55)],
            default => [fake()->boolean(30), fake()->boolean(25)],
        };

        $findingStatus = fn (bool $present) => match (true) {
            $present && $quality === 'clean' => 'pass',
            $present && $quality === 'mixed' => fake()->randomElement(['pass', 'warn']),
            $present => 'warn',
            $quality === 'risky' => 'fail',
            default => 'warn',
        };

        $licenseConfidence = match ($quality) {
            'clean' => round(fake()->randomFloat(2, 0.78, 0.95), 2),
            'mixed' => round(fake()->randomFloat(2, 0.52, 0.77), 2),
            default => round(fake()->randomFloat(2, 0.20, 0.51), 2),
        };

        $negativeSignals = match ($quality) {
            'clean' => [],
            'mixed' => fake()->boolean(20) ? [fake()->randomElement([
                'One negative review mentioning billing dispute',
            ])] : [],
            default => [
                fake()->randomElement([
                    'Multiple negative reviews citing unresolved customer issues',
                    'Social media activity suggests customer service complaints',
                    'BBB complaint history detected',
                ]),
            ],
        };

        $overallFindingStatus = $findingStatus($licensePresent);

        return [
            'license_signals' => [
                'present' => $licensePresent,
                'confidence' => $licenseConfidence,
                'notes' => $licensePresent
                    ? ($quality === 'clean' ? 'License number format is consistent with the stated jurisdiction.' : 'License number provided; format is plausible but not externally verifiable.')
                    : 'No license number provided; cannot assess compliance.',
            ],
            'insurance_signals' => [
                'present' => $insurancePresent,
                'confidence' => match ($quality) {
                    'clean' => round(fake()->randomFloat(2, 0.72, 0.92), 2),
                    'mixed' => round(fake()->randomFloat(2, 0.48, 0.71), 2),
                    default => round(fake()->randomFloat(2, 0.15, 0.47), 2),
                },
                'notes' => $insurancePresent
                    ? ($quality === 'clean' ? 'Insurance provider is a recognised national carrier.' : 'Insurance provider name was provided but coverage type is unspecified.')
                    : 'No insurance provider listed; coverage cannot be verified.',
            ],
            'dba_consistency' => [
                'consistent' => $quality !== 'risky' || fake()->boolean(30),
                'notes' => $quality === 'clean'
                    ? 'DBA and legal name are distinct but plausible for the stated industry.'
                    : ($quality === 'mixed' ? 'Minor naming inconsistency noted — acceptable with explanation.' : 'DBA differs significantly from the legal entity name; explanation required.'),
            ],
            'name_website_alignment' => [
                'aligned' => $quality !== 'risky',
                'confidence' => match ($quality) {
                    'clean' => round(fake()->randomFloat(2, 0.75, 0.96), 2),
                    'mixed' => round(fake()->randomFloat(2, 0.50, 0.74), 2),
                    default => round(fake()->randomFloat(2, 0.18, 0.49), 2),
                },
                'notes' => match ($quality) {
                    'clean' => 'Domain name is closely aligned with the company name and content matches the stated industry.',
                    'mixed' => 'Website content partially aligns with stated industry; minor discrepancies noted.',
                    default => 'No website provided or website content does not match stated business activity.',
                },
            ],
            'industry_alignment' => [
                'aligned' => $quality !== 'risky' || fake()->boolean(40),
                'confidence' => match ($quality) {
                    'clean' => round(fake()->randomFloat(2, 0.82, 0.97), 2),
                    'mixed' => round(fake()->randomFloat(2, 0.58, 0.81), 2),
                    default => round(fake()->randomFloat(2, 0.25, 0.57), 2),
                },
                'notes' => match ($quality) {
                    'clean' => 'Stated industry aligns well with contact profile, business description, and website content.',
                    'mixed' => 'Industry plausible but contact background is in an adjacent field.',
                    default => 'Stated industry is inconsistent with available evidence.',
                },
            ],
            'years_in_operation_estimate' => match ($quality) {
                'clean' => fake()->randomElement(['3–7 years', '7+ years']),
                'mixed' => fake()->randomElement(['1–3 years', '3–7 years']),
                default => fake()->randomElement(['Under 1 year', '1–3 years']),
            },
            'negative_public_signals' => $negativeSignals,
            'customer_sentiment_indicators' => [
                match ($quality) {
                    'clean' => 'Mostly positive reviews across third-party platforms.',
                    'mixed' => 'Mixed sentiment detected; a few negative reviews among positive ones.',
                    default => 'Predominantly negative or absent public sentiment.',
                },
            ],
            'findings' => [
                ['label' => 'Business License', 'status' => $overallFindingStatus, 'confidence' => $licenseConfidence],
                ['label' => 'Insurance Coverage', 'status' => $findingStatus($insurancePresent), 'confidence' => match ($quality) {
                    'clean' => round(fake()->randomFloat(2, 0.72, 0.92), 2),
                    'mixed' => round(fake()->randomFloat(2, 0.48, 0.71), 2),
                    default => round(fake()->randomFloat(2, 0.15, 0.47), 2),
                }],
                ['label' => 'Website Alignment', 'status' => $quality === 'clean' ? 'pass' : ($quality === 'mixed' ? fake()->randomElement(['pass', 'warn']) : 'fail'), 'confidence' => match ($quality) {
                    'clean' => round(fake()->randomFloat(2, 0.75, 0.96), 2),
                    'mixed' => round(fake()->randomFloat(2, 0.50, 0.74), 2),
                    default => round(fake()->randomFloat(2, 0.18, 0.49), 2),
                }],
                ['label' => 'Industry Alignment', 'status' => $quality === 'risky' ? 'warn' : 'pass', 'confidence' => match ($quality) {
                    'clean' => round(fake()->randomFloat(2, 0.82, 0.97), 2),
                    'mixed' => round(fake()->randomFloat(2, 0.58, 0.81), 2),
                    default => round(fake()->randomFloat(2, 0.25, 0.57), 2),
                }],
                ['label' => 'DBA Consistency', 'status' => $quality === 'clean' ? 'pass' : ($quality === 'mixed' ? fake()->randomElement(['pass', 'warn']) : 'warn'), 'confidence' => match ($quality) {
                    'clean' => round(fake()->randomFloat(2, 0.80, 0.97), 2),
                    'mixed' => round(fake()->randomFloat(2, 0.55, 0.79), 2),
                    default => round(fake()->randomFloat(2, 0.30, 0.54), 2),
                }],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function kycAssessmentPayload(string $riskLevel = 'medium'): array
    {
        $score = match ($riskLevel) {
            'low' => fake()->numberBetween(5, 28),
            'medium' => fake()->numberBetween(32, 58),
            'high' => fake()->numberBetween(62, 84),
            'critical' => fake()->numberBetween(85, 99),
            default => fake()->numberBetween(32, 58),
        };

        $action = match ($riskLevel) {
            'low' => 'approve',
            'medium' => 'manual_review',
            'high', 'critical' => 'reject',
            default => 'manual_review',
        };

        $confidence = match ($riskLevel) {
            'low' => round(fake()->randomFloat(2, 0.87, 0.97), 2),
            'medium' => round(fake()->randomFloat(2, 0.70, 0.86), 2),
            default => round(fake()->randomFloat(2, 0.78, 0.94), 2),
        };

        $signals = [
            'low' => [
                ['signal' => 'Application is complete with all required fields populated', 'severity' => 'low'],
                ['signal' => 'Identity consistency score meets the high-confidence threshold', 'severity' => 'low'],
                ['signal' => 'License and insurance both verified at high confidence', 'severity' => 'low'],
            ],
            'medium' => [
                ['signal' => 'License confidence is moderate — external verification recommended', 'severity' => 'medium'],
                ['signal' => 'Limited web presence reduces confidence in legitimacy signals', 'severity' => 'low'],
                ['signal' => 'Insurance provider unspecified or low confidence', 'severity' => 'medium'],
            ],
            'high' => [
                ['signal' => 'Business license not provided or failed validation', 'severity' => 'high'],
                ['signal' => 'Multiple application inconsistencies identified in due diligence', 'severity' => 'high'],
                ['signal' => 'Negative public signals detected during business validation', 'severity' => 'medium'],
                ['signal' => 'Identity consistency score is below the acceptable threshold', 'severity' => 'high'],
            ],
            'critical' => [
                ['signal' => 'No verifiable business presence found across any channel', 'severity' => 'high'],
                ['signal' => 'Contact details could not be matched to any registered entity', 'severity' => 'high'],
                ['signal' => 'Multiple immediate red flags raised during due diligence', 'severity' => 'high'],
                ['signal' => 'Both license and insurance are absent with no explanation', 'severity' => 'high'],
                ['signal' => 'Identity consistency score is critically low', 'severity' => 'high'],
            ],
        ];

        $complianceNotes = match ($riskLevel) {
            'low' => [
                'Assessment conducted per standard KYC protocol.',
                'No sanctions or PEP matches detected.',
                'Identity consistency score exceeds the recommended minimum threshold.',
            ],
            'medium' => [
                'Assessment conducted per standard KYC protocol.',
                'No sanctions matches detected; PEP screening inconclusive.',
                'Manual review recommended before approval to resolve moderate-confidence signals.',
            ],
            default => [
                'Assessment conducted per standard KYC protocol.',
                'Risk profile exceeds the threshold for automatic approval.',
                'Escalation to senior compliance reviewer is recommended.',
            ],
        };

        $memos = [
            'low' => 'Application presents a strong legitimacy profile. Due diligence identified consistent identity signals and a complete submission. Business validation confirmed license and insurance at high confidence. No sanctions or adverse signals detected. Recommended for approval.',
            'medium' => 'Application requires manual review before a decision can be made. Due diligence noted minor completeness gaps and moderate identity consistency. Business validation found license and insurance signals at moderate confidence only. Additional documentation — a copy of the business license and proof of insurance — is recommended before proceeding.',
            'high' => 'Application presents elevated risk indicators that preclude automatic approval. Due diligence flagged immediate red flags including application inconsistencies and a below-threshold identity score. Business validation found license verification failed and negative public signals were detected. The cumulative risk profile does not support onboarding without further investigation.',
            'critical' => 'Application is not suitable for onboarding based on available information. Multiple critical risk signals were identified across both due diligence and business validation. No verifiable business credentials could be established and the identity consistency score is critically low. Rejection is the recommended outcome.',
        ];

        return [
            'risk_score' => $score,
            'risk_level' => $riskLevel,
            'recommended_action' => $action,
            'confidence' => $confidence,
            'risk_signals' => $signals[$riskLevel] ?? $signals['medium'],
            'compliance_notes' => $complianceNotes,
            'decision_memo' => $memos[$riskLevel] ?? $memos['medium'],
        ];
    }

    /**
     * Generate usage analysis data consistent with the given trend.
     *
     * - growing: healthy MoM growth, growth signals, no churn risk
     * - stable: flat MoM, modest activity, balanced signals
     * - declining: negative MoM, churn risk indicators present
     *
     * @return array<string, mixed>
     */
    private function usageAnalysisPayload(string $trend = 'stable'): array
    {
        [$prevMin, $prevMax] = [1000, 8000];
        $previous = round(fake()->randomFloat(2, $prevMin, $prevMax), 2);

        $current = match ($trend) {
            'growing' => round($previous * fake()->randomFloat(2, 1.10, 1.35), 2),
            'declining' => round($previous * fake()->randomFloat(2, 0.68, 0.92), 2),
            default => round($previous * fake()->randomFloat(2, 0.96, 1.06), 2),
        };

        $changePct = round((($current - $previous) / max($previous, 1)) * 100, 2);

        $growthSignals = match ($trend) {
            'growing' => [
                'Transaction volume increased '.fake()->numberBetween(10, 30).'% month-over-month',
                fake()->randomElement([
                    'New users added in the past 30 days',
                    'Feature adoption expanded to previously unused modules',
                ]),
                fake()->boolean(50) ? 'Support ticket resolution rate improved significantly' : null,
            ],
            'stable' => fake()->boolean(60) ? [fake()->randomElement([
                'Feature adoption has held steady over the past quarter',
                'User engagement metrics are consistent with previous periods',
            ])] : [],
            default => [],
        };

        $churnRisk = match ($trend) {
            'declining' => [
                'Transaction volume has declined for '.fake()->numberBetween(2, 4).' consecutive months',
                fake()->randomElement([
                    'Admin user has not logged in for '.fake()->numberBetween(21, 45).' days',
                    'Core feature usage is down '.fake()->numberBetween(20, 40).'% from the prior quarter',
                ]),
                fake()->boolean(60) ? 'Open support tickets remain unresolved beyond SLA' : null,
            ],
            'stable' => fake()->boolean(30) ? [fake()->randomElement([
                'Minor decline in reporting feature usage over the past 30 days',
            ])] : [],
            default => [],
        };

        $underutilized = match ($trend) {
            'growing' => fake()->randomElements(['document_generation', 'exports'], fake()->numberBetween(0, 1)),
            'stable' => fake()->randomElements(['document_generation', 'exports', 'api_calls'], fake()->numberBetween(1, 2)),
            default => fake()->randomElements(['document_generation', 'exports', 'api_calls', 'reporting'], fake()->numberBetween(2, 3)),
        };

        $engagementSummary = match ($trend) {
            'growing' => 'Business shows strong and growing engagement across core features. Multiple users are active and transaction volume is trending upward.',
            'stable' => 'Business shows consistent engagement with steady feature usage. Activity is reliable but growth opportunities exist in underutilised modules.',
            default => 'Engagement has softened over the past quarter. Transaction volume and feature activity are trending downward — a check-in is warranted.',
        };

        $summaryMemo = match ($trend) {
            'growing' => 'Business is performing well with a positive MoM growth trajectory. A proactive conversation about plan expansion and advanced feature adoption would be timely.',
            'stable' => 'Business health is stable. An onboarding review to drive adoption of underutilised features could improve retention and unlock upsell opportunities.',
            default => 'Account health indicators are declining. An urgent check-in is recommended to identify blockers, address open support issues, and assess churn risk.',
        };

        return [
            'active_users' => match ($trend) {
                'growing' => fake()->numberBetween(8, 25),
                'stable' => fake()->numberBetween(3, 10),
                default => fake()->numberBetween(1, 4),
            },
            'engagement_summary' => $engagementSummary,
            'transaction_volume_trend' => $trend,
            'lifetime_value' => round(fake()->randomFloat(2, match ($trend) {
                'growing' => 15000,
                'stable' => 5000,
                default => 1000,
            }, match ($trend) {
                'growing' => 85000,
                'stable' => 30000,
                default => 12000,
            }), 2),
            'period_comparison' => [
                'current' => $current,
                'previous' => $previous,
                'change_pct' => $changePct,
            ],
            'underutilized_features' => $underutilized,
            'growth_signals' => array_values(array_filter($growthSignals)),
            'churn_risk_indicators' => array_values(array_filter($churnRisk)),
            'training_opportunities' => match ($trend) {
                'growing' => fake()->boolean(40) ? ['Exports feature adoption is low — onboarding session could improve utilisation'] : [],
                'stable' => fake()->randomElements([
                    'Exports feature has never been used — onboarding session recommended',
                    'API integration training may help drive further automation',
                ], fake()->numberBetween(1, 2)),
                default => [
                    'Document generation adoption is critically low — feature walkthrough may re-engage users',
                    'API calls volume is zero — explore integration opportunities with account manager',
                ],
            },
            'upsell_opportunities' => match ($trend) {
                'growing' => [
                    'Transaction volume warrants a higher plan tier',
                    fake()->boolean(60) ? 'User seat utilisation is approaching capacity — upgrade conversation recommended' : null,
                ],
                'stable' => fake()->boolean(50) ? ['API usage patterns suggest integration expansion potential'] : [],
                default => [],
            },
            'summary_memo' => $summaryMemo,
            'analyzed_at' => now()->toIso8601String(),
        ];
    }
}

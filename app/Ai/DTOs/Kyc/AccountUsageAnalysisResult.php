<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class AccountUsageAnalysisResult
{
    /**
     * @param  string[]  $underutilizedFeatures
     * @param  string[]  $growthSignals
     * @param  string[]  $churnRiskIndicators
     * @param  string[]  $trainingOpportunities
     * @param  string[]  $upsellOpportunities
     */
    public function __construct(
        public readonly int $activeUsers,
        public readonly string $engagementSummary,
        public readonly string $transactionVolumeTrend,
        public readonly float $lifetimeValue,
        public readonly PeriodComparison $periodComparison,
        public readonly array $underutilizedFeatures,
        public readonly array $growthSignals,
        public readonly array $churnRiskIndicators,
        public readonly array $trainingOpportunities,
        public readonly array $upsellOpportunities,
        public readonly string $summaryMemo,
        public readonly string $analyzedAt,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            activeUsers: (int) $data['active_users'],
            engagementSummary: $data['engagement_summary'],
            transactionVolumeTrend: $data['transaction_volume_trend'],
            lifetimeValue: (float) $data['lifetime_value'],
            periodComparison: PeriodComparison::fromArray($data['period_comparison']),
            underutilizedFeatures: $data['underutilized_features'],
            growthSignals: $data['growth_signals'],
            churnRiskIndicators: $data['churn_risk_indicators'],
            trainingOpportunities: $data['training_opportunities'],
            upsellOpportunities: $data['upsell_opportunities'],
            summaryMemo: $data['summary_memo'],
            analyzedAt: $data['analyzed_at'],
        );
    }
}

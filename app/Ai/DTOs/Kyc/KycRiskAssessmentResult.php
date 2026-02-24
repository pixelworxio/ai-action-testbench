<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class KycRiskAssessmentResult
{
    /**
     * @param  RiskSignal[]  $riskSignals
     * @param  string[]  $complianceNotes
     */
    public function __construct(
        public readonly int $riskScore,
        public readonly string $riskLevel,
        public readonly string $recommendedAction,
        public readonly float $confidence,
        public readonly array $riskSignals,
        public readonly array $complianceNotes,
        public readonly string $decisionMemo,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            riskScore: (int) $data['risk_score'],
            riskLevel: $data['risk_level'],
            recommendedAction: $data['recommended_action'],
            confidence: (float) $data['confidence'],
            riskSignals: array_map(
                static fn (array $s): RiskSignal => RiskSignal::fromArray($s),
                $data['risk_signals'],
            ),
            complianceNotes: $data['compliance_notes'],
            decisionMemo: $data['decision_memo'],
        );
    }
}

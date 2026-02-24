<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class DueDiligenceResult
{
    /**
     * @param  string[]  $businessLegitimacyIndicators
     * @param  string[]  $immediateRedFlags
     * @param  string[]  $inconsistencies
     */
    public function __construct(
        public readonly array $businessLegitimacyIndicators,
        public readonly float $identityConsistencyScore,
        public readonly string $webPresenceSummary,
        public readonly array $immediateRedFlags,
        public readonly int $completenessScore,
        public readonly array $inconsistencies,
        public readonly string $recommendedPriority,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            businessLegitimacyIndicators: $data['business_legitimacy_indicators'],
            identityConsistencyScore: (float) $data['identity_consistency_score'],
            webPresenceSummary: $data['web_presence_summary'],
            immediateRedFlags: $data['immediate_red_flags'],
            completenessScore: (int) $data['completeness_score'],
            inconsistencies: $data['inconsistencies'],
            recommendedPriority: $data['recommended_priority'],
        );
    }
}

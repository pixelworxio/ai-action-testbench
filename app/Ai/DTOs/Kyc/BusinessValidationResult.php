<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class BusinessValidationResult
{
    /**
     * @param  string[]  $negativePublicSignals
     * @param  string[]  $customerSentimentIndicators
     * @param  ValidationFinding[]  $findings
     */
    public function __construct(
        public readonly ValidationSignal $licenseSignals,
        public readonly ValidationSignal $insuranceSignals,
        public readonly ConsistencyCheck $dbaConsistency,
        public readonly AlignmentCheck $nameWebsiteAlignment,
        public readonly AlignmentCheck $industryAlignment,
        public readonly string $yearsInOperationEstimate,
        public readonly array $negativePublicSignals,
        public readonly array $customerSentimentIndicators,
        public readonly array $findings,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            licenseSignals: ValidationSignal::fromArray($data['license_signals']),
            insuranceSignals: ValidationSignal::fromArray($data['insurance_signals']),
            dbaConsistency: ConsistencyCheck::fromArray($data['dba_consistency']),
            nameWebsiteAlignment: AlignmentCheck::fromArray($data['name_website_alignment']),
            industryAlignment: AlignmentCheck::fromArray($data['industry_alignment']),
            yearsInOperationEstimate: $data['years_in_operation_estimate'],
            negativePublicSignals: $data['negative_public_signals'],
            customerSentimentIndicators: $data['customer_sentiment_indicators'],
            findings: array_map(
                static fn (array $f): ValidationFinding => ValidationFinding::fromArray($f),
                $data['findings'],
            ),
        );
    }
}

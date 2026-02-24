<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class ValidationFinding
{
    public function __construct(
        public readonly string $label,
        public readonly string $status,
        public readonly float $confidence,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            label: $data['label'],
            status: $data['status'],
            confidence: (float) $data['confidence'],
        );
    }
}

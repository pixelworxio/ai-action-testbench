<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class ValidationSignal
{
    public function __construct(
        public readonly bool $present,
        public readonly float $confidence,
        public readonly string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            present: (bool) $data['present'],
            confidence: (float) $data['confidence'],
            notes: $data['notes'],
        );
    }
}

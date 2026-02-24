<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class AlignmentCheck
{
    public function __construct(
        public readonly bool $aligned,
        public readonly float $confidence,
        public readonly string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            aligned: (bool) $data['aligned'],
            confidence: (float) $data['confidence'],
            notes: $data['notes'],
        );
    }
}

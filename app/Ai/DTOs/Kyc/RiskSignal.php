<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class RiskSignal
{
    public function __construct(
        public readonly string $signal,
        public readonly string $severity,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            signal: $data['signal'],
            severity: $data['severity'],
        );
    }
}

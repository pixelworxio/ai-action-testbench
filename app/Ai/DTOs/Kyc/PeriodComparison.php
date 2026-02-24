<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class PeriodComparison
{
    public function __construct(
        public readonly float $current,
        public readonly float $previous,
        public readonly float $changePct,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            current: (float) $data['current'],
            previous: (float) $data['previous'],
            changePct: (float) $data['change_pct'],
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class ConsistencyCheck
{
    public function __construct(
        public readonly bool $consistent,
        public readonly string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            consistent: (bool) $data['consistent'],
            notes: $data['notes'],
        );
    }
}

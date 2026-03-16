<?php

declare(strict_types=1);

namespace BigShield\Types;

/**
 * Response from a batch email validation request.
 */
class BatchValidateResponse
{
    /**
     * @param ValidationResult[] $results Array of validation results.
     * @param int $total Total number of emails submitted.
     * @param int $completed Number of validations completed.
     */
    public function __construct(
        public readonly array $results,
        public readonly int $total,
        public readonly int $completed,
    ) {
    }

    /**
     * Create a BatchValidateResponse from an associative array (API response).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $results = array_map(
            fn(array $r) => ValidationResult::fromArray($r),
            $data['results'] ?? [],
        );

        return new self(
            results: $results,
            total: (int) ($data['total'] ?? 0),
            completed: (int) ($data['completed'] ?? 0),
        );
    }
}

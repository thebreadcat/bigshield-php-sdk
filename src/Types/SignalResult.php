<?php

declare(strict_types=1);

namespace BigShield\Types;

/**
 * Result from an individual validation signal.
 */
class SignalResult
{
    /**
     * @param string $name Signal name identifier.
     * @param string $tier Signal tier (e.g. "tier1", "tier2").
     * @param float $scoreImpact Impact on the overall risk score.
     * @param float $confidence Confidence level of the signal (0.0-1.0).
     * @param string $description Human-readable description of the signal result.
     * @param string $executedAt ISO 8601 timestamp when the signal was executed.
     * @param float $durationMs Execution duration in milliseconds.
     * @param array<string, mixed> $details Additional signal-specific details.
     */
    public function __construct(
        public readonly string $name,
        public readonly string $tier,
        public readonly float $scoreImpact,
        public readonly float $confidence,
        public readonly string $description,
        public readonly string $executedAt,
        public readonly float $durationMs,
        public readonly array $details = [],
    ) {
    }

    /**
     * Create a SignalResult from an associative array (API response).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) ($data['name'] ?? ''),
            tier: (string) ($data['tier'] ?? ''),
            scoreImpact: (float) ($data['score_impact'] ?? 0),
            confidence: (float) ($data['confidence'] ?? 0),
            description: (string) ($data['description'] ?? ''),
            executedAt: (string) ($data['executed_at'] ?? ''),
            durationMs: (float) ($data['duration_ms'] ?? 0),
            details: (array) ($data['details'] ?? []),
        );
    }
}

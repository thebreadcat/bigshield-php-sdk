<?php

declare(strict_types=1);

namespace BigShield\Types;

/**
 * Complete validation result for a single email address.
 *
 * @phpstan-type RiskLevel 'very_low'|'low'|'medium'|'high'|'very_high'
 * @phpstan-type Recommendation 'accept'|'review'|'reject'
 * @phpstan-type ValidationStatus 'pending'|'partial'|'completed'|'failed'
 * @phpstan-type FraudDecision 'allow'|'block'|'require_verification'|'review'
 */
class ValidationResult
{
    /**
     * @param string $id Unique validation identifier.
     * @param string $email The validated email address.
     * @param string $status Validation status: pending, partial, completed, or failed.
     * @param float $riskScore Composite risk score (0-100).
     * @param string $riskLevel Risk level: very_low, low, medium, high, very_high.
     * @param string $recommendation Action recommendation: accept, review, reject.
     * @param SignalResult[] $signals Individual signal results.
     * @param string $createdAt ISO 8601 timestamp when the validation was created.
     * @param string $updatedAt ISO 8601 timestamp when the validation was last updated.
     * @param string|null $fraudDecision Fraud decision: allow, block, require_verification, review.
     * @param string[]|null $fraudFlags List of triggered fraud flag identifiers.
     * @param string|null $tier1CompletedAt ISO 8601 timestamp when Tier 1 signals completed.
     * @param string|null $tier2CompletedAt ISO 8601 timestamp when Tier 2 signals completed.
     * @param string|null $tier3CompletedAt ISO 8601 timestamp when Tier 3 signals completed.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $email,
        public readonly string $status,
        public readonly float $riskScore,
        public readonly string $riskLevel,
        public readonly string $recommendation,
        public readonly array $signals,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly ?string $fraudDecision = null,
        public readonly ?array $fraudFlags = null,
        public readonly ?string $tier1CompletedAt = null,
        public readonly ?string $tier2CompletedAt = null,
        public readonly ?string $tier3CompletedAt = null,
    ) {
    }

    /**
     * Returns true if the recommendation is "accept".
     */
    public function isValid(): bool
    {
        return $this->recommendation === 'accept';
    }

    /**
     * Create a ValidationResult from an associative array (API response).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $signals = array_map(
            fn(array $s) => SignalResult::fromArray($s),
            $data['signals'] ?? [],
        );

        return new self(
            id: (string) ($data['id'] ?? ''),
            email: (string) ($data['email'] ?? ''),
            status: (string) ($data['status'] ?? 'pending'),
            riskScore: (float) ($data['risk_score'] ?? 0),
            riskLevel: (string) ($data['risk_level'] ?? 'medium'),
            recommendation: (string) ($data['recommendation'] ?? 'review'),
            signals: $signals,
            createdAt: (string) ($data['created_at'] ?? ''),
            updatedAt: (string) ($data['updated_at'] ?? ''),
            fraudDecision: $data['fraud_decision'] ?? null,
            fraudFlags: $data['fraud_flags'] ?? null,
            tier1CompletedAt: $data['tier1_completed_at'] ?? null,
            tier2CompletedAt: $data['tier2_completed_at'] ?? null,
            tier3CompletedAt: $data['tier3_completed_at'] ?? null,
        );
    }
}

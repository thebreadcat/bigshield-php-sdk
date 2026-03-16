<?php

declare(strict_types=1);

namespace BigShield\Types;

/**
 * Usage statistics for the current API key.
 */
class UsageStats
{
    /**
     * @param string $apiKeyPrefix Prefix of the API key (e.g. "ev_live_abc").
     * @param string $plan Current plan name.
     * @param array{start: string, end: string} $period Billing period start and end (ISO 8601).
     * @param array{total: int, limit: int, remaining: int} $usage Usage counts for the period.
     * @param array<array{date: string, count: int}> $daily Daily usage breakdown.
     */
    public function __construct(
        public readonly string $apiKeyPrefix,
        public readonly string $plan,
        public readonly array $period,
        public readonly array $usage,
        public readonly array $daily,
    ) {
    }

    /**
     * Create UsageStats from an associative array (API response).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $period = $data['period'] ?? [];
        $usage = $data['usage'] ?? [];

        return new self(
            apiKeyPrefix: (string) ($data['api_key_prefix'] ?? ''),
            plan: (string) ($data['plan'] ?? ''),
            period: [
                'start' => (string) ($period['start'] ?? ''),
                'end' => (string) ($period['end'] ?? ''),
            ],
            usage: [
                'total' => (int) ($usage['total'] ?? 0),
                'limit' => (int) ($usage['limit'] ?? 0),
                'remaining' => (int) ($usage['remaining'] ?? 0),
            ],
            daily: array_map(
                fn(array $d) => [
                    'date' => (string) ($d['date'] ?? ''),
                    'count' => (int) ($d['count'] ?? 0),
                ],
                $data['daily'] ?? [],
            ),
        );
    }
}

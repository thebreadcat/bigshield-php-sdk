<?php

declare(strict_types=1);

namespace BigShield\Types;

/**
 * API health status response.
 *
 * @phpstan-type HealthStatus 'ok'|'degraded'|'down'
 */
class HealthResponse
{
    /**
     * @param string $status Health status: ok, degraded, or down.
     * @param string $version API version string.
     * @param string $timestamp ISO 8601 timestamp of the health check.
     * @param array<string, string> $services Status of individual services.
     */
    public function __construct(
        public readonly string $status,
        public readonly string $version,
        public readonly string $timestamp,
        public readonly array $services,
    ) {
    }

    /**
     * Create a HealthResponse from an associative array (API response).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            status: (string) ($data['status'] ?? 'down'),
            version: (string) ($data['version'] ?? ''),
            timestamp: (string) ($data['timestamp'] ?? ''),
            services: (array) ($data['services'] ?? []),
        );
    }
}

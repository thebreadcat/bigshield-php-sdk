<?php

declare(strict_types=1);

namespace BigShield\Exceptions;

/**
 * Raised when the rate limit is exceeded (429).
 */
class RateLimitException extends BigShieldException
{
    /**
     * @param int $retryAfter Seconds until the rate limit resets.
     * @param string $message Human-readable error description.
     */
    public function __construct(
        protected readonly int $retryAfter = 60,
        string $message = 'Rate limit exceeded',
    ) {
        parent::__construct(
            message: $message,
            errorCode: 'RATE_LIMIT_EXCEEDED',
            status: 429,
            details: ['retry_after' => $retryAfter],
        );
    }

    /**
     * Get the number of seconds until the rate limit resets.
     */
    public function getRetryAfter(): int
    {
        return $this->retryAfter;
    }
}

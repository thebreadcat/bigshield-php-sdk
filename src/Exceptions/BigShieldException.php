<?php

declare(strict_types=1);

namespace BigShield\Exceptions;

use Exception;

/**
 * Base exception for all BigShield API errors.
 */
class BigShieldException extends Exception
{
    /**
     * @param string $message Human-readable error description.
     * @param string $code Machine-readable error code (e.g. "UNKNOWN_ERROR").
     * @param int $status HTTP status code (0 for network/timeout errors).
     * @param array<string, mixed>|null $details Additional error details from the API.
     */
    public function __construct(
        string $message,
        protected readonly string $errorCode = 'UNKNOWN_ERROR',
        protected readonly int $status = 0,
        protected readonly ?array $details = null,
    ) {
        parent::__construct($message, $status);
    }

    /**
     * Get the machine-readable error code.
     */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * Get the HTTP status code.
     */
    public function getStatus(): int
    {
        return $this->status;
    }

    /**
     * Get additional error details from the API.
     *
     * @return array<string, mixed>|null
     */
    public function getDetails(): ?array
    {
        return $this->details;
    }
}

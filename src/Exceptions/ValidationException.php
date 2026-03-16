<?php

declare(strict_types=1);

namespace BigShield\Exceptions;

/**
 * Raised for invalid request parameters (400).
 */
class ValidationException extends BigShieldException
{
    /**
     * @param string $message Human-readable error description.
     * @param array<string, mixed>|null $details Additional validation error details.
     */
    public function __construct(
        string $message = 'Validation error',
        ?array $details = null,
    ) {
        parent::__construct(
            message: $message,
            errorCode: 'VALIDATION_ERROR',
            status: 400,
            details: $details,
        );
    }
}

<?php

declare(strict_types=1);

namespace BigShield\Exceptions;

/**
 * Raised when the API key is invalid or missing (401).
 */
class AuthException extends BigShieldException
{
    public function __construct(string $message = 'Invalid or missing API key')
    {
        parent::__construct(
            message: $message,
            errorCode: 'UNAUTHORIZED',
            status: 401,
        );
    }
}

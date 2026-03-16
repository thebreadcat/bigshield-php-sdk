<?php

declare(strict_types=1);

namespace BigShield;

use BigShield\Exceptions\AuthException;
use BigShield\Exceptions\BigShieldException;
use BigShield\Exceptions\RateLimitException;
use BigShield\Exceptions\ValidationException;

/**
 * Internal HTTP client with retry logic and error handling.
 *
 * Uses ext-curl for HTTP requests. Retries on 5xx errors and network
 * failures with exponential backoff.
 *
 * @internal
 */
class HttpClient
{
    private readonly string $baseUrl;

    /**
     * @param string $apiKey BigShield API key.
     * @param string $baseUrl Base URL for the BigShield API.
     * @param float $timeout Request timeout in seconds.
     * @param int $retries Maximum number of retry attempts on transient errors.
     */
    public function __construct(
        private readonly string $apiKey,
        string $baseUrl,
        private readonly float $timeout,
        private readonly int $retries,
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Make an HTTP request to the BigShield API.
     *
     * @param string $method HTTP method (GET, POST, PUT, DELETE).
     * @param string $path API path (e.g. "/api/v1/validate").
     * @param array<string, mixed>|null $body Request body (will be JSON-encoded).
     * @return array<string, mixed> Decoded JSON response body.
     *
     * @throws AuthException On 401 responses.
     * @throws RateLimitException On 429 responses.
     * @throws ValidationException On 400 responses.
     * @throws BigShieldException On all other API or network errors.
     */
    public function request(string $method, string $path, ?array $body = null): array
    {
        $url = $this->baseUrl . $path;
        $lastError = null;

        for ($attempt = 0; $attempt <= $this->retries; $attempt++) {
            $ch = curl_init();

            try {
                curl_setopt_array($ch, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => (int) ceil($this->timeout),
                    CURLOPT_CONNECTTIMEOUT => (int) min(10, ceil($this->timeout)),
                    CURLOPT_HTTPHEADER => [
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . $this->apiKey,
                        'Accept: application/json',
                    ],
                    CURLOPT_CUSTOMREQUEST => strtoupper($method),
                ]);

                if ($body !== null) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
                }

                // Capture response headers for Retry-After
                $responseHeaders = [];
                curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, string $header) use (&$responseHeaders): int {
                    $parts = explode(':', $header, 2);
                    if (count($parts) === 2) {
                        $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                    }
                    return strlen($header);
                });

                $responseBody = curl_exec($ch);

                if ($responseBody === false) {
                    $curlError = curl_error($ch);
                    $curlErrno = curl_errno($ch);
                    $lastError = new BigShieldException(
                        message: match ($curlErrno) {
                            CURLE_OPERATION_TIMEDOUT, CURLE_OPERATION_TIMEOUTED => 'Request timed out',
                            default => "Network error: {$curlError}",
                        },
                        errorCode: match ($curlErrno) {
                            CURLE_OPERATION_TIMEDOUT, CURLE_OPERATION_TIMEOUTED => 'TIMEOUT',
                            default => 'NETWORK_ERROR',
                        },
                        status: 0,
                    );

                    if ($attempt < $this->retries) {
                        $this->sleep($attempt);
                        continue;
                    }

                    throw $lastError;
                }

                $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

                if ($statusCode >= 200 && $statusCode < 300) {
                    return json_decode((string) $responseBody, true, 512, JSON_THROW_ON_ERROR);
                }

                // Parse error body
                $errorBody = [];
                try {
                    $errorBody = json_decode((string) $responseBody, true, 512, JSON_THROW_ON_ERROR) ?? [];
                } catch (\JsonException) {
                    // Non-JSON error response
                }

                $message = $errorBody['error'] ?? $errorBody['message'] ?? (string) $responseBody;

                // Non-retryable client errors
                if ($statusCode === 401) {
                    throw new AuthException($message ?: 'Invalid or missing API key');
                }

                if ($statusCode === 429) {
                    $retryAfter = (int) ($responseHeaders['retry-after'] ?? 60);
                    throw new RateLimitException(
                        retryAfter: $retryAfter,
                        message: $message ?: 'Rate limit exceeded',
                    );
                }

                if ($statusCode === 400) {
                    throw new ValidationException(
                        message: $message ?: 'Validation error',
                        details: $errorBody['details'] ?? null,
                    );
                }

                // Other 4xx errors -- don't retry
                if ($statusCode >= 400 && $statusCode < 500) {
                    throw new BigShieldException(
                        message: $message ?: "API error ({$statusCode})",
                        errorCode: $errorBody['code'] ?? 'API_ERROR',
                        status: $statusCode,
                        details: $errorBody['details'] ?? null,
                    );
                }

                // 5xx errors -- retry
                $lastError = new BigShieldException(
                    message: "Server error ({$statusCode})",
                    errorCode: $errorBody['code'] ?? 'SERVER_ERROR',
                    status: $statusCode,
                    details: $errorBody['details'] ?? null,
                );

                if ($attempt < $this->retries) {
                    $this->sleep($attempt);
                    continue;
                }

                throw $lastError;
            } finally {
                curl_close($ch);
            }
        }

        throw $lastError ?? new BigShieldException('Request failed');
    }

    /**
     * Sleep with exponential backoff: 0.5s, 1s, 2s, ...
     */
    private function sleep(int $attempt): void
    {
        $microseconds = (int) (500_000 * (2 ** $attempt));
        usleep($microseconds);
    }
}

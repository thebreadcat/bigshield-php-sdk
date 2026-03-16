<?php

declare(strict_types=1);

namespace BigShield;

use BigShield\Types\BatchValidateResponse;
use BigShield\Types\HealthResponse;
use BigShield\Types\UsageStats;
use BigShield\Types\ValidationResult;

/**
 * BigShield email validation client.
 *
 * Multi-signal email validation to detect fake signups, burner emails,
 * and disposable domains.
 *
 * Usage:
 *
 *     $client = new \BigShield\BigShield('ev_live_abc123');
 *     $result = $client->validate('user@example.com');
 *     echo $result->riskScore;     // 0-100
 *     echo $result->isValid();     // true if recommendation is "accept"
 */
class BigShield
{
    private readonly HttpClient $http;

    /**
     * Create a new BigShield client.
     *
     * @param string $apiKey Your BigShield API key (ev_live_* or ev_test_*).
     * @param array{
     *     baseUrl?: string,
     *     timeout?: float,
     *     retries?: int,
     * } $options Client configuration options.
     *
     * @throws \InvalidArgumentException If the API key is empty.
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('API key is required');
        }

        $this->http = new HttpClient(
            apiKey: $apiKey,
            baseUrl: $options['baseUrl'] ?? 'https://www.bigshield.app',
            timeout: $options['timeout'] ?? 30.0,
            retries: $options['retries'] ?? 2,
        );
    }

    /**
     * Validate a single email address.
     *
     * Returns Tier 1 results immediately with status "partial".
     * Use `wait: true` to long-poll until Tier 2 signals complete.
     *
     * @param string $email The email address to validate.
     * @param array{
     *     wait?: bool,
     *     webhook_url?: string,
     *     metadata?: array<string, mixed>,
     *     ip?: string,
     *     fingerprint?: string,
     *     user_agent?: string,
     * } $options Validation options.
     * @return ValidationResult The validation result with risk score, signals, and recommendation.
     *
     * @throws Exceptions\BigShieldException On API errors.
     */
    public function validate(string $email, array $options = []): ValidationResult
    {
        $body = ['email' => $email];

        if (!empty($options['wait'])) {
            $body['wait'] = true;
        }
        if (isset($options['webhook_url'])) {
            $body['webhook_url'] = $options['webhook_url'];
        }
        if (isset($options['metadata'])) {
            $body['metadata'] = $options['metadata'];
        }
        if (isset($options['ip'])) {
            $body['ip'] = $options['ip'];
        }
        if (isset($options['fingerprint'])) {
            $body['fingerprint'] = $options['fingerprint'];
        }
        if (isset($options['user_agent'])) {
            $body['user_agent'] = $options['user_agent'];
        }

        $data = $this->http->request('POST', '/api/v1/validate', $body);

        return ValidationResult::fromArray($data);
    }

    /**
     * Retrieve a validation result by ID.
     *
     * Useful for polling Tier 2/3 signal completion after an initial
     * validate() call returns with status "partial".
     *
     * @param string $id The validation ID.
     * @return ValidationResult The validation result.
     *
     * @throws Exceptions\BigShieldException On API errors.
     */
    public function getValidation(string $id): ValidationResult
    {
        $data = $this->http->request('GET', "/api/v1/validate/{$id}");

        return ValidationResult::fromArray($data);
    }

    /**
     * Validate multiple email addresses in a single request.
     *
     * Maximum batch size depends on your plan (5-100 emails).
     *
     * @param string[] $emails Array of email addresses to validate.
     * @param array{
     *     webhook_url?: string,
     *     ip?: string,
     *     fingerprint?: string,
     *     user_agent?: string,
     * } $options Batch validation options.
     * @return BatchValidateResponse The batch validation results.
     *
     * @throws Exceptions\BigShieldException On API errors.
     */
    public function batchValidate(array $emails, array $options = []): BatchValidateResponse
    {
        $body = ['emails' => array_values($emails)];

        if (isset($options['webhook_url'])) {
            $body['webhook_url'] = $options['webhook_url'];
        }
        if (isset($options['ip'])) {
            $body['ip'] = $options['ip'];
        }
        if (isset($options['fingerprint'])) {
            $body['fingerprint'] = $options['fingerprint'];
        }
        if (isset($options['user_agent'])) {
            $body['user_agent'] = $options['user_agent'];
        }

        $data = $this->http->request('POST', '/api/v1/validate/batch', $body);

        return BatchValidateResponse::fromArray($data);
    }

    /**
     * Get usage statistics for the current API key.
     *
     * @return UsageStats Usage statistics including plan, period, and daily breakdown.
     *
     * @throws Exceptions\BigShieldException On API errors.
     */
    public function getUsage(): UsageStats
    {
        $data = $this->http->request('GET', '/api/v1/usage');

        return UsageStats::fromArray($data);
    }

    /**
     * Check API health status.
     *
     * @return HealthResponse Health status of the API and its services.
     *
     * @throws Exceptions\BigShieldException On API errors.
     */
    public function health(): HealthResponse
    {
        $data = $this->http->request('GET', '/api/v1/health');

        return HealthResponse::fromArray($data);
    }

    /**
     * Register a webhook URL for validation completion events.
     *
     * @param string $url The webhook URL to receive callbacks.
     * @param string[]|null $events Event types to subscribe to (null for all events).
     * @return array<string, mixed> Webhook registration response.
     *
     * @throws Exceptions\BigShieldException On API errors.
     */
    public function registerWebhook(string $url, ?array $events = null): array
    {
        $body = ['url' => $url];

        if ($events !== null) {
            $body['events'] = $events;
        }

        return $this->http->request('POST', '/api/v1/webhooks', $body);
    }

    /**
     * Poll until a validation reaches "completed" or "failed" status.
     *
     * Repeatedly calls getValidation() until the status is terminal or
     * the maximum number of attempts is exceeded.
     *
     * @param string $id The validation ID to poll.
     * @param array{
     *     interval?: float,
     *     maxAttempts?: int,
     * } $options Polling options.
     * @return ValidationResult The final validation result.
     *
     * @throws Exceptions\BigShieldException On API errors.
     */
    public function waitForCompletion(string $id, array $options = []): ValidationResult
    {
        $interval = $options['interval'] ?? 1.0;
        $maxAttempts = $options['maxAttempts'] ?? 30;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $result = $this->getValidation($id);

            if ($result->status === 'completed' || $result->status === 'failed') {
                return $result;
            }

            usleep((int) ($interval * 1_000_000));
        }

        // Return last result after max attempts exhausted
        return $this->getValidation($id);
    }
}

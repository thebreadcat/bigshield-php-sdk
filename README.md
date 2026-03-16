# BigShield PHP SDK

Official PHP SDK for the [BigShield](https://bigshield.app) email validation API. Detect fake signups, burner emails, and disposable domains with 30+ detection signals.

## Requirements

- PHP 8.0+
- ext-curl
- ext-json

## Installation

```bash
composer require bigshield/bigshield
```

## Quick Start

```php
<?php
use BigShield\BigShield;

$client = new BigShield('ev_live_...');
$result = $client->validate('user@example.com');

echo $result->riskScore;       // 0-100
echo $result->fraudDecision;   // 'allow' | 'block' | 'review' | 'require_verification'
echo $result->recommendation;  // 'accept' | 'review' | 'reject'

if ($result->fraudDecision === 'block') {
    throw new \RuntimeException('Please use a valid email address');
}
```

## Configuration

```php
// Simple
$client = new BigShield('ev_live_...');

// Advanced options
$client = new BigShield('ev_live_...', [
    'baseUrl' => 'https://bigshield.app',  // default
    'timeout' => 30.0,                      // request timeout in seconds
    'retries' => 2,                          // retry on 5xx errors
]);
```

## Methods

### `validate(string $email, array $options = []): ValidationResult`

Validate a single email address.

```php
$result = $client->validate('user@example.com', [
    'ip' => $_SERVER['REMOTE_ADDR'],
    'user_agent' => $_SERVER['HTTP_USER_AGENT'],
    'fingerprint' => $clientFingerprint,
    'wait' => true,                                // long-poll for async signals
    'webhook_url' => 'https://myapp.com/webhook',
    'metadata' => ['source' => 'signup'],
]);

echo $result->fraudDecision;
print_r($result->fraudFlags);   // e.g. ['proxy_ip', 'burner_domain']
print_r($result->signals);      // individual signal results
```

### `batchValidate(array $emails, array $options = []): BatchValidateResponse`

Validate multiple emails in a single request. Max batch size depends on your plan.

```php
$batch = $client->batchValidate(
    ['user1@gmail.com', 'fake@tempmail.com', 'real@company.org'],
    ['ip' => $_SERVER['REMOTE_ADDR']]
);

$blocked = array_filter($batch->results, fn($r) => $r->fraudDecision === 'block');
echo "Blocked " . count($blocked) . " of {$batch->total} emails";
```

### `getValidation(string $id): ValidationResult`

Retrieve a previous validation result by ID.

```php
$result = $client->getValidation('val_a1b2c3d4');
```

### `waitForCompletion(string $id, array $options = []): ValidationResult`

Poll until async signals complete.

```php
$initial = $client->validate('user@example.com');

if ($initial->status === 'partial') {
    $final = $client->waitForCompletion($initial->id, [
        'interval' => 1.0,     // poll every 1s
        'maxAttempts' => 30,   // give up after 30s
    ]);
}
```

### `getUsage(): UsageStats`

Get current usage statistics.

```php
$usage = $client->getUsage();
echo "{$usage->usage->total} / {$usage->usage->limit} validations used";
```

### `health(): HealthResponse`

Check API health status.

```php
$health = $client->health();
echo $health->status;
```

### `registerWebhook(string $url, ?array $events = null): array`

Register a webhook URL for validation events.

```php
$client->registerWebhook('https://myapp.com/webhook', ['validation.completed']);
```

## Error Handling

```php
use BigShield\Exceptions\AuthException;
use BigShield\Exceptions\RateLimitException;
use BigShield\Exceptions\BigShieldException;

try {
    $result = $client->validate('test@example.com');
} catch (AuthException $e) {
    // Invalid or missing API key (401)
} catch (RateLimitException $e) {
    // Rate limit exceeded (429)
    echo "Retry after {$e->retryAfter} seconds";
} catch (BigShieldException $e) {
    // Other API error
    echo $e->getCode() . ' ' . $e->getMessage();
}
```

## Documentation

Full API documentation is available at [bigshield.app/docs](https://bigshield.app/docs).

## License

MIT

---
name: moneroo-development
description: Integrate Moneroo payments and payouts in a Laravel application with the official moneroo/moneroo-laravel SDK, including checkout initialization, transaction verification, statuses, exceptions and tests.
---

# Moneroo Development

## When to use this skill

Use this skill when integrating Moneroo into a Laravel application: accepting mobile-money or card payments, sending payouts, verifying a transaction, handling Moneroo statuses and exceptions, or writing tests for Moneroo calls.

## Requirements

- PHP 8.2+ and Laravel 12 or 13.
- A Moneroo secret key stored in `MONEROO_SECRET_KEY`.
- The package is auto-discovered and exposes `monerooPayment()` / `monerooPayout()` helpers plus `MonerooPayment` / `MonerooPayout` facade aliases.

## Install

```shell
composer require moneroo/moneroo-laravel
php artisan moneroo:install
```

Add the key to `.env`:

```env
MONEROO_SECRET_KEY=your-secret-key
```

The SDK reads `config('moneroo.secretKey')` and calls `https://api.moneroo.io/v1`. Never expose the secret key to the browser.

## Resolve the service

Prefer constructor injection, the helpers, or the prefixed aliases:

```php
use Moneroo\Laravel\Payment;

$payment = app(Payment::class);
$payment = monerooPayment();
$payment = \MonerooPayment::init($data);
```

Avoid the generic `Payment` / `Payout` facade aliases in application code: they can collide with your own models or facades.

## Payments

### Initialize a payment

```php
use Moneroo\Laravel\Payment;

$payment = (new Payment())->init([
    'amount' => 5000,
    'currency' => 'XOF',
    'description' => 'Order #123',
    'return_url' => route('checkout.return'),
    'customer' => [
        'email' => 'customer@example.com',
        'first_name' => 'Aminata',
        'last_name' => 'Diallo',
        // 'phone' => '22961000000',
    ],
    'metadata' => ['order_id' => '123'], // string values only
    // 'methods' => ['card', 'orange_ci'], // omit to allow every method
]);

return redirect()->away($payment->checkout_url);
```

Required fields: `amount`, `currency`, `return_url`, `customer.email`, `customer.first_name`, `customer.last_name`. `metadata` only accepts string values.

### Verify, retrieve and process

```php
$payment = (new Payment())->verify($transactionId);
$payment = (new Payment())->get($transactionId);
$payment = (new Payment())->markAsProcessed($transactionId);
```

`markAsProcessed()` is beta and must be enabled on the Moneroo account. Use it after handling a successful payment to prevent duplicate processing.

Always call `verify()` before fulfilling an order. Do not rely on the `return_url` query string alone.

## Payouts

```php
use Moneroo\Laravel\Payout;

$payout = (new Payout())->init([
    'amount' => 1000,
    'currency' => 'XOF',
    'description' => 'Payout for order #123',
    'method' => 'mtn_bj',
    'customer' => [
        'email' => 'customer@example.com',
        'first_name' => 'Aminata',
        'last_name' => 'Diallo',
    ],
    // Method-specific account fields, for example:
    'account_number' => '22961000000',
]);

$payout = (new Payout())->verify($transactionId);
$payout = (new Payout())->get($transactionId);
```

Each payout method requires its own account fields. Check the Moneroo documentation for the selected `method` before calling `init()`.

## Statuses

```php
use Moneroo\Laravel\Payment\Status as PaymentStatus;
use Moneroo\Laravel\Payout\Status as PayoutStatus;

if ($payment->status === PaymentStatus::SUCCESS->value) {
    // Confirmed payment.
}
```

- Payment: `INITIATED`, `PENDING`, `SUCCESS`, `FAILED`, `CANCELLED`.
- Payout: `INITIATED`, `PENDING`, `FAILED`.
- `INITIATED` and `PENDING` are transient; `SUCCESS`, `FAILED` and `CANCELLED` are final for payments. Treat `CANCELLED` as a failed payment.

## Exceptions

All exceptions are in `Moneroo\Laravel\Exceptions`:

| Exception | Cause |
|---|---|
| `InvalidPayloadException` | 400, 422, invalid or missing secret key |
| `UnauthorizedException` | 401 |
| `ForbiddenException` | 403 |
| `InvalidResourceException` | 404 |
| `NotAcceptableException` | 406 |
| `ServiceUnavailableException` | 503 |
| `ServerErrorException` | other statuses, connection and JSON errors |

```php
use Moneroo\Laravel\Exceptions\InvalidPayloadException;
use Moneroo\Laravel\Exceptions\UnauthorizedException;

try {
    $payment = (new Payment())->init($data);
} catch (UnauthorizedException $e) {
    report($e);
    return back()->withErrors('Moneroo authentication failed. Check MONEROO_SECRET_KEY.');
} catch (InvalidPayloadException $e) {
    return back()->withErrors($e->getMessage());
}
```

## Development mode

Point the SDK at a local or staging API by adding these keys to `config/moneroo.php`:

```php
'devMode' => true,
'devBaseUrl' => 'http://localhost:8000/v1',
```

## Testing

Use Laravel's HTTP fake; the SDK uses the `Http` facade.

```php
use Illuminate\Support\Facades\Http;
use Moneroo\Laravel\Payment;

Http::fake([
    'https://api.moneroo.io/v1/payments/initialize' => Http::response([
        'success' => true,
        'data' => [
            'id' => 'trx_123',
            'checkout_url' => 'https://checkout.moneroo.io/trx_123',
        ],
    ]),
]);

config(['moneroo.secretKey' => 'test-secret']);

$payment = (new Payment())->init([
    'amount' => 1000,
    'currency' => 'XOF',
    'return_url' => 'https://example.com/return',
    'customer' => [
        'email' => 'customer@example.com',
        'first_name' => 'Aminata',
        'last_name' => 'Diallo',
    ],
]);

$this->assertSame('https://checkout.moneroo.io/trx_123', $payment->checkout_url);
```

Also fake error responses (401, 422, 503) to cover the exception mapping.

## Conventions

- Keep HTTP calls on the server; never ship the secret key in front-end code.
- One service per resource: `Payment` for incoming money, `Payout` for outgoing money.
- Store the transaction id and status in your database, then reconcile with `verify()`.
- Prefer `metadata` with string keys and values to correlate Moneroo transactions with your records.

## Moneroo Laravel SDK

This package is the official Laravel SDK for [Moneroo](https://moneroo.io), a payment orchestration service for African mobile money and card payments. It wraps the Moneroo REST API (`https://api.moneroo.io/v1`) and provides payments, payouts, status enums and typed exceptions. It requires PHP 8.2+ and Laravel 12 or 13.

### Installation and configuration

@verbatim
<code-snippet name="Install and configure Moneroo" lang="shell">
composer require moneroo/moneroo-laravel
php artisan moneroo:install
</code-snippet>
@endverbatim

Set `MONEROO_SECRET_KEY` in `.env`. The SDK reads `config('moneroo.secretKey')`, so the published config must stay available as `config/moneroo.php`. Never expose the secret key in client-side code.

### Conventions

- Resolve the services with the `monerooPayment()` and `monerooPayout()` helpers, or inject `Moneroo\Laravel\Payment` / `Moneroo\Laravel\Payout`. The `MonerooPayment` and `MonerooPayout` aliases are safe; the generic `Payment` / `Payout` aliases may collide with application classes.
- Methods return the decoded `data` object from the API (`stdClass`), not an Eloquent model or array.
- Always verify a transaction server-side with `verify()` before fulfilling an order. Never trust the `return_url` query string alone.
- Catch the typed exceptions listed below instead of checking HTTP status codes.
- `Payment::markAsProcessed()` is a beta feature; it must be enabled on the Moneroo account before use.

### Payments

@verbatim
<code-snippet name="Initialize and redirect to checkout" lang="php">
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
    ],
    'metadata' => ['order_id' => '123'],
]);

return redirect()->away($payment->checkout_url);
</code-snippet>
@endverbatim

Once the customer returns, verify the transaction:

@verbatim
<code-snippet name="Verify a payment" lang="php">
$payment = (new Payment())->verify($transactionId);

if ($payment->status === \Moneroo\Laravel\Payment\Status::SUCCESS->value) {
    // Mark the order as paid.
}
</code-snippet>
@endverbatim

Payment methods: `init(array $data)`, `verify(string $transactionId)`, `get(string $transactionId)` and `markAsProcessed(string $transactionId)`.

### Payouts

@verbatim
<code-snippet name="Initialize a payout" lang="php">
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
]);
</code-snippet>
@endverbatim

Payouts expose `init(array $data)`, `verify(string $transactionId)` and `get(string $transactionId)`. Each payout `method` requires its own account fields (for example `account_number` or `phone`); check the Moneroo documentation for the selected method.

### Status enums

- `Moneroo\Laravel\Payment\Status`: `INITIATED`, `PENDING`, `SUCCESS`, `FAILED`, `CANCELLED`.
- `Moneroo\Laravel\Payout\Status`: `INITIATED`, `PENDING`, `FAILED`.
- Enums are string-backed; compare with `Status::SUCCESS->value` when the API returns a plain string.

### Exceptions

| Exception | HTTP status |
|---|---|
| `UnauthorizedException` | 401 |
| `ForbiddenException` | 403 |
| `InvalidResourceException` | 404 |
| `InvalidPayloadException` | 400, 422, invalid/absent secret key |
| `NotAcceptableException` | 406 |
| `ServiceUnavailableException` | 503 |
| `ServerErrorException` | other statuses, connection and JSON errors |

All exceptions live in `Moneroo\Laravel\Exceptions` and extend `Exception`. Wrap calls in `try` / `catch` to show a useful message to the user or to retry a transient failure.

### Local development

To target a local or staging API, add `devMode` and `devBaseUrl` to `config/moneroo.php`:

@verbatim
<code-snippet name="Enable dev mode" lang="php">
'devMode' => true,
'devBaseUrl' => 'http://localhost:8000/v1',
</code-snippet>
@endverbatim

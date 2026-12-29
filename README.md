# MixPixel

A type-safe, provider-independent Laravel conversion tracking package by MixCode shipping a Core engine with internal **Facebook (Meta)** and **TikTok** drivers for both browser pixels and server-side conversion APIs.

## Requirements

- PHP `^8.4` (`8.4`, `8.5`)
- Laravel `^11.0 || ^12.0 || ^13.0`
- Zero external advertising SDK dependencies (uses Laravel's built-in HTTP Client)

## Installation

```bash
composer require mix-code/mix-pixel
php artisan vendor:publish --tag="mix-pixel-config"
```

Optionally publish the Blade views:

```bash
php artisan vendor:publish --tag="mix-pixel-views"
```

## Configuration

All defaults live in `config/mix-pixel.php` as `config:cache`-safe scalar values resolved into typed enums at runtime:

```dotenv
MIX_PIXEL_ENABLED=true
MIX_PIXEL_DEFAULT_CURRENCY=EGP

MIX_PIXEL_FACEBOOK_ENABLED=true
MIX_PIXEL_FACEBOOK_PIXEL_ID=1234567890
MIX_PIXEL_FACEBOOK_ACCESS_TOKEN=your-system-user-token
MIX_PIXEL_FACEBOOK_TEST_EVENTS_ENABLED=false
MIX_PIXEL_FACEBOOK_TEST_EVENT_CODE=

MIX_PIXEL_TIKTOK_ENABLED=true
MIX_PIXEL_TIKTOK_PIXEL_ID=CXXXXXXXXXXXX
MIX_PIXEL_TIKTOK_ACCESS_TOKEN=your-tiktok-access-token
MIX_PIXEL_TIKTOK_TEST_EVENTS_ENABLED=false
MIX_PIXEL_TIKTOK_TEST_EVENT_CODE=
```

Multiple destinations (accounts/pixels) are supported per driver under `drivers.{driver}.destinations`. Meta and TikTok `test_events` settings are strictly opt-in and scoped per destination. Always disable Test Events before production.

## Usage

### Basic Tracking (Inherits Configured Defaults)

```php
use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Facades\MixPixel;

$report = MixPixel::track(ConversionEvent::Purchase, value: 1200.00, currency: 'EGP')
    ->eventId((string) $order->tracking_id)
    ->source(EventSource::Website)
    ->sourceUrl(url()->current())
    ->contents([
        new ContentItem(id: 'SKU-1', quantity: 1, price: 1200.00, name: 'Running Shoes'),
    ])
    ->customer(new CustomerData(
        email: $order->email,
        phone: $order->phone,
        clientIpAddress: request()->ip(),
        clientUserAgent: request()->userAgent(),
        fbp: request()->cookie('_fbp'),
        fbc: request()->cookie('_fbc'),
        ttp: request()->cookie('_ttp'),
        ttclid: request()->query('ttclid'),
    ))
    ->toBrowser()
    ->toServer()
    ->dispatch();
```

### Per-Operation Driver & Destination Overrides

Overrides are immutable, local to that single call, deduplicated deterministically, and never mutate config. Empty overrides (`->drivers([])`, `->via([])`) throw `InvalidDriverSelectionException`.

```php
use MixCode\MixPixel\Core\Enums\Driver;

MixPixel::track(ConversionEvent::Lead)
    ->drivers([Driver::Facebook]) // or ->for(Driver::Facebook)
    ->destination(Driver::Facebook, 'staging')
    ->toServer()
    ->dispatch();
```

### Custom Events

```php
use MixCode\MixPixel\Core\Data\CustomEvent;

MixPixel::track(CustomEvent::make('BookDemo'))
    ->for(Driver::Facebook)
    ->toServer()
    ->dispatch();
```

## Browser Scripts & Deferred Events Across Redirects

Register the explicit middleware alias on web routes where deferred events should be restored (it is **not** globally registered, so stateless/API routes are never affected):

```php
Route::middleware(['web', 'mix-pixel.restore-deferred'])->group(function () {
    // pages rendering Blade layout
});
```

Place the Blade components in your layout:

```blade
<head>
    <x-mix-pixel::scripts />
</head>
<body>
    ...
    <x-mix-pixel::events />
</body>
```

Flash browser events across a redirect while optionally sending server events immediately with the **exact same `eventId`**:

```php
// Browser-only deferred
MixPixel::track(ConversionEvent::Lead)
    ->defer(); // alias: ->flash()

// Immediate server delivery + deferred browser pixel on redirect
MixPixel::track(ConversionEvent::Purchase, value: 1200.00, currency: 'EGP')
    ->eventId($order->tracking_id)
    ->customer($customer)
    ->deferBrowser()
    ->toServer()
    ->dispatch();
```

Customer PII is stripped before session flash storage. Session flash is a short-lived browser handoff across redirects — not durable server delivery.

## Queues & Retries

Server delivery runs synchronously by default. Enable queuing globally (`MIX_PIXEL_QUEUE_ENABLED=true`) or per event:

```php
MixPixel::track(ConversionEvent::Purchase, value: 1200.00, currency: 'EGP')
    ->queued() // or ->sync()
    ->toServer()
    ->dispatch();
```

Queued calls return `DeliveryStatus::Queued` (distinct from `DeliveryStatus::Delivered`). `SendServerConversionJob` serializes only normalized payload data, driver enum value, and destination name — never access tokens or service instances. Transient failures (429/5xx/timeouts) throw `TransientDeliveryException` for bounded retry; permanent failures call `fail()`.

## Diagnostics & Testing

Check driver readiness without printing secrets:

```bash
php artisan mix-pixel:diagnose
```

Fake tracking in application tests:

```php
$fake = MixPixel::fake();

// Run code under test...

$fake->assertTracked(ConversionEvent::Purchase)
    ->assertSentToDriver(Driver::Facebook)
    ->assertDeferred(ConversionEvent::Purchase);
```

Run package verification:

```bash
composer test
composer analyse
vendor/bin/pint --test
```

## Privacy & Security

- Raw customer PII (`email`, `phone`, names, addresses, `external_id`) is normalized and SHA-256 hashed inside each driver; pre-hashed values can be passed via `IdentityHash::sha256($hex)` to avoid double hashing.
- Technical context fields (`ip`, `user_agent`, `fbp`, `fbc`, `ttp`, `ttclid`) remain plaintext as required by Meta and TikTok.
- Inline browser payloads are encoded with `SafeJsonEncoder` (`JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR`).
- Access tokens are sent via headers (`Authorization: Bearer` for Meta, `Access-Token` for TikTok), never logged, never placed in URLs, and redacted from error messages.
- Hashing does not automatically make personal data anonymous; the host application remains responsible for consent and legal compliance.

## Documentation

- [`docs/SPECIFICATION.md`](docs/SPECIFICATION.md)
- [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md)
- [`docs/PUBLIC_API.md`](docs/PUBLIC_API.md)
- [`docs/CONFIGURATION.md`](docs/CONFIGURATION.md)
- [`docs/DRIVERS.md`](docs/DRIVERS.md)
- [`docs/FACEBOOK.md`](docs/FACEBOOK.md)
- [`docs/TIKTOK.md`](docs/TIKTOK.md)
- [`docs/DEFERRED_EVENTS.md`](docs/DEFERRED_EVENTS.md)
- [`docs/QUEUES_AND_RETRIES.md`](docs/QUEUES_AND_RETRIES.md)
- [`docs/IDENTITY_AND_PRIVACY.md`](docs/IDENTITY_AND_PRIVACY.md)
- [`docs/TESTING.md`](docs/TESTING.md)

## License

The MIT License (MIT). Please see [LICENSE.md](LICENSE.md) for more information.

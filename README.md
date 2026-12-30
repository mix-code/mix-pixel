# MixPixel

[![Latest Version on Packagist](https://img.shields.io/packagist/v/mix-code/mix-pixel.svg?style=flat-square)](https://packagist.org/packages/mix-code/mix-pixel)
[![Total Downloads](https://img.shields.io/packagist/dt/mix-code/mix-pixel.svg?style=flat-square)](https://packagist.org/packages/mix-code/mix-pixel)
[![PHP Version Require](https://img.shields.io/packagist/dependency-v/mix-code/mix-pixel/php.svg?style=flat-square)](https://packagist.org/packages/mix-code/mix-pixel)
[![License](https://img.shields.io/packagist/l/mix-code/mix-pixel.svg?style=flat-square)](LICENSE.md)

A type-safe, provider-independent Laravel conversion tracking package by MixCode shipping a Core engine with internal **Facebook (Meta)** and **TikTok** drivers for both browser pixels and server-side conversion APIs.

The package is a stateless tracking and delivery layer with **zero external advertising SDK dependencies** and **zero database tables or migrations**.

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
  - [Environment Variables](#environment-variables)
  - [Config Reference](#config-reference)
  - [Multiple Destinations](#multiple-destinations)
- [Type-Safe Public API](#type-safe-public-api)
  - [Basic Tracking](#basic-tracking)
  - [Enums & Provider Mappings](#enums--provider-mappings)
  - [Custom Events](#custom-events)
  - [Fluent Builder Reference](#fluent-builder-reference)
  - [Per-Operation Overrides](#per-operation-overrides)
  - [Inspecting Results & Reports](#inspecting-results--reports)
- [Facebook (Meta) Driver](#facebook-meta-driver)
- [TikTok Driver](#tiktok-driver)
- [Browser Scripts & Deferred Events](#browser-scripts--deferred-events)
- [Queues, Retries & Lifecycle Events](#queues-retries--lifecycle-events)
- [Identity & Privacy](#identity--privacy)
- [Extending with Custom Drivers](#extending-with-custom-drivers)
- [Diagnostics](#diagnostics)
- [Testing](#testing)
- [Laravel Boost](#laravel-boost)
- [Documentation Index](#documentation-index)
- [License](#license)

---

## Requirements

- PHP `^8.4` (`8.4`, `8.5`)
- Laravel `^11.0 || ^12.0 || ^13.0`
- `spatie/laravel-package-tools` `^1.16`

---

## Installation

Install the package via Composer:

```bash
composer require mix-code/mix-pixel
```

Publish the configuration file:

```bash
php artisan vendor:publish --tag="mix-pixel-config"
```

Optionally publish the Blade views:

```bash
php artisan vendor:publish --tag="mix-pixel-views"
```

---

## Configuration

All defaults live in `config/mix-pixel.php` as `config:cache`-safe scalar values resolved into typed enums at the package boundary by `ConfigRepositoryAdapter`, `DefaultsResolver`, and `DestinationResolver`.

### Environment Variables

```dotenv
MIX_PIXEL_ENABLED=true
MIX_PIXEL_DEFAULT_CURRENCY=EGP
MIX_PIXEL_AUTO_PAGE_VIEW=true
MIX_PIXEL_AUTO_IDENTIFY_USER=true
MIX_PIXEL_AUTO_REQUEST_CONTEXT=true
MIX_PIXEL_AUTH_GUARD=
MIX_PIXEL_MISSING_SESSION=skip

# Queue (server delivery is synchronous by default)
MIX_PIXEL_QUEUE_ENABLED=false
MIX_PIXEL_QUEUE_CONNECTION=
MIX_PIXEL_QUEUE_NAME=default

# HTTP timeouts (seconds)
MIX_PIXEL_HTTP_TIMEOUT=10
MIX_PIXEL_HTTP_CONNECT_TIMEOUT=5

# Facebook (Meta)
MIX_PIXEL_FACEBOOK_ENABLED=true
MIX_PIXEL_FACEBOOK_API_VERSION=v23.0
MIX_PIXEL_FACEBOOK_BASE_URL=https://graph.facebook.com
MIX_PIXEL_FACEBOOK_AUTO_PAGE_VIEW=true
MIX_PIXEL_FACEBOOK_PIXEL_ID=1234567890
MIX_PIXEL_FACEBOOK_ACCESS_TOKEN=your-system-user-token
MIX_PIXEL_FACEBOOK_TEST_EVENTS_ENABLED=false
MIX_PIXEL_FACEBOOK_TEST_EVENT_CODE=

# TikTok
MIX_PIXEL_TIKTOK_ENABLED=true
MIX_PIXEL_TIKTOK_API_VERSION=v1.3
MIX_PIXEL_TIKTOK_BASE_URL=https://business-api.tiktok.com/open_api
MIX_PIXEL_TIKTOK_AUTO_PAGE_VIEW=true
MIX_PIXEL_TIKTOK_PIXEL_ID=CXXXXXXXXXXXX
MIX_PIXEL_TIKTOK_ACCESS_TOKEN=your-tiktok-access-token
MIX_PIXEL_TIKTOK_TEST_EVENTS_ENABLED=false
MIX_PIXEL_TIKTOK_TEST_EVENT_CODE=
```

### Config Reference

| Key | Type | Default | Description |
| --- | --- | --- | --- |
| `enabled` | `bool` | `true` | Global switch. When `false`, tracking returns `Skipped` (`globally_disabled`) and Blade emits nothing. |
| `defaults.drivers` | `list<string>` | `['facebook', 'tiktok']` | Default drivers resolved into `Driver` enum instances. |
| `defaults.delivery` | `list<string>` | `['browser', 'server']` | Default delivery channels resolved into `DeliveryMethod` enum instances. |
| `defaults.source` | `string` | `'website'` | Default event origin resolved into `EventSource`. |
| `defaults.currency` | `?string` | `'USD'` | Default ISO currency code (uppercased during resolution). |
| `auto_page_view.enabled` | `bool` | `true` | Enables opt-out automatic `PageView` with a shared `event_id` across Browser & Server. |
| `auto_page_view.delivery` | `list<string>` | `['browser', 'server']` | Delivery channels for automatic `PageView`. |
| `identity.auto_resolve_authenticated_user` | `bool` | `true` | Automatically fills missing `email` (`em`/`email`) and `external_id` from the authenticated user. |
| `identity.auto_resolve_request_context` | `bool` | `true` | Automatically fills missing `clientIpAddress`, `clientUserAgent`, `_fbp`, `_fbc`, `_ttp`, and `ttclid` from the current request. |
| `identity.guard` | `?string` | `null` | Optional Auth guard name used for user resolution. |
| `identity.email_attribute` | `string` | `'email'` | User attribute read for the email address. |
| `deferred.session_key` | `string` | `'mix_pixel.deferred_events'` | Session flash key used across redirects. |
| `deferred.max_events` | `int` | `50` | Maximum queued deferred browser events stored in session flash. |
| `deferred.missing_session` | `'skip'\|'throw'` | `'skip'` | Behavior when `defer()` is called without an attached session. |
| `queue.enabled` | `bool` | `false` | Enables asynchronous server delivery globally. |
| `queue.connection` | `?string` | `null` | Queue connection name for `SendServerConversionJob`. |
| `queue.queue` | `string` | `'default'` | Queue name for `SendServerConversionJob`. |
| `queue.tries` | `int` | `3` | Maximum retry attempts for transient failures. |
| `queue.backoff` | `list<int>` | `[10, 60, 300]` | Retry backoff intervals in seconds. |
| `http.timeout` | `int` | `10` | Total HTTP request timeout (seconds). |
| `http.connect_timeout` | `int` | `5` | HTTP connection timeout (seconds). |
| `drivers.{driver}` | `array` | See config | Driver `enabled`, `api_version`, `base_url`, `auto_page_view`, `default_destination`, and `destinations`. |

### Multiple Destinations

Each driver supports multiple named destinations (pixels/accounts). Test Events settings are scoped strictly per destination so staging test codes never leak to production:

```php
'facebook' => [
    'enabled' => true,
    'api_version' => 'v23.0',
    'base_url' => 'https://graph.facebook.com',
    'auto_page_view' => false,
    'default_destination' => 'production',
    'destinations' => [
        'production' => [
            'pixel_id' => env('MIX_PIXEL_FACEBOOK_PIXEL_ID'),
            'access_token' => env('MIX_PIXEL_FACEBOOK_ACCESS_TOKEN'),
            'test_events' => [
                'enabled' => false,
                'event_code' => null,
            ],
        ],
        'staging' => [
            'pixel_id' => env('MIX_PIXEL_FACEBOOK_STAGING_PIXEL_ID'),
            'access_token' => env('MIX_PIXEL_FACEBOOK_STAGING_ACCESS_TOKEN'),
            'test_events' => [
                'enabled' => true,
                'event_code' => env('MIX_PIXEL_FACEBOOK_STAGING_TEST_CODE'),
            ],
        ],
    ],
],
```

---

## Type-Safe Public API

Finite choices use PHP string-backed enums or validated value objects rather than arbitrary strings. You can call the `MixPixel` Facade or inject `MixCode\MixPixel\Core\Contracts\ConversionTracker`.

### Basic Tracking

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
    ->referrer(url()->previous())
    ->orderId($order->number)
    ->contents([
        new ContentItem(
            id: 'SKU-1',
            quantity: 1,
            price: 1200.00,
            name: 'Running Shoes',
            brand: 'MixCode',
        ),
    ])
    ->contentType('product')
    ->customer(new CustomerData(
        email: $order->email,
        phone: $order->phone,
        firstName: $order->first_name,
        lastName: $order->last_name,
        country: 'EG',
        externalId: (string) $order->user_id,
        // Request context (IP, user agent, _fbp, _fbc, _ttp, ttclid) is automatically
        // fetched from the current request; pass them only to override.
    ))
    ->toBrowser()
    ->toServer()
    ->dispatch();
```

### Enums & Provider Mappings

**`Driver`** (`MixCode\MixPixel\Core\Enums\Driver`): `Facebook` (`facebook`), `TikTok` (`tiktok`).

**`DeliveryMethod`** (`MixCode\MixPixel\Core\Enums\DeliveryMethod`): `Browser` (`browser`), `Server` (`server`).

**`ConversionEvent`** (`MixCode\MixPixel\Core\Enums\ConversionEvent`):

| Enum Case | Backing Value | Facebook (Meta) | TikTok |
| --- | --- | --- | --- |
| `PageView` | `page_view` | `PageView` | `PageView` |
| `ViewContent` | `view_content` | `ViewContent` | `ViewContent` |
| `Search` | `search` | `Search` | `Search` |
| `Lead` | `lead` | `Lead` | `SubmitForm` |
| `CompleteRegistration` | `complete_registration` | `CompleteRegistration` | `CompleteRegistration` |
| `AddToCart` | `add_to_cart` | `AddToCart` | `AddToCart` |
| `InitiateCheckout` | `initiate_checkout` | `InitiateCheckout` | `InitiateCheckout` |
| `Purchase` | `purchase` | `Purchase` | `CompletePayment` |

**`EventSource`** (`MixCode\MixPixel\Core\Enums\EventSource`) — independent from `DeliveryMethod`:

| Enum Case | Backing Value | Meta `action_source` | TikTok `event_source` |
| --- | --- | --- | --- |
| `Website` | `website` | `website` | `web` |
| `App` | `app` | `app` | `app` |
| `Email` | `email` | `email` | `crm` |
| `PhoneCall` | `phone_call` | `phone_call` | `offline` |
| `Chat` | `chat` | `chat` | `crm` |
| `PhysicalStore` | `physical_store` | `physical_store` | `offline` |
| `SystemGenerated` | `system_generated` | `system_generated` | `crm` |
| `BusinessMessaging` | `business_messaging` | `business_messaging` | `crm` |
| `Other` | `other` | `other` | *Unsupported* (`DeliveryStatus::Unsupported`) |

**`DeliveryStatus`** (`MixCode\MixPixel\Core\Enums\DeliveryStatus`):
- Successful (`isSuccessful() === true`): `Delivered`, `Collected`, `Deferred`, `Queued`
- Failure (`isFailure() === true`): `Failed`, `InvalidConfiguration`
- Non-failure non-delivery: `Skipped`, `Unsupported`

### Custom Events

`MixPixel::track()` rejects raw strings. Use `CustomEvent::make()`, which trims and validates against `/^[A-Za-z][A-Za-z0-9 _-]{0,49}$/` (throwing `InvalidEventNameException` otherwise):

```php
use MixCode\MixPixel\Core\Data\CustomEvent;

MixPixel::track(CustomEvent::make('BookDemo'))
    ->for(Driver::Facebook)
    ->toServer()
    ->dispatch();
```

### Fluent Builder Reference

`ConversionBuilder` is **immutable** — every fluent method returns a cloned instance without mutating the original builder or global config.

| Method | Purpose |
| --- | --- |
| `eventId(string $eventId)` | Sets explicit deduplication ID (defaults to generated UUID v4). |
| `occurredAt(DateTimeImmutable $timestamp)` | Overrides event timestamp. |
| `source(EventSource $source)` | Sets event origin (independent of delivery channel). |
| `sourceUrl(?string $url)` | Sets page/event URL (`event_source_url` / `page.url`). |
| `referrer(?string $referrer)` | Sets referring URL (`page.referrer` for TikTok). |
| `value(?float $value)` / `currency(?string $currency)` | Sets monetary value and uppercased ISO currency. |
| `contents(array $contents)` | Sets `list<ContentItem>`. |
| `contentIds(array $contentIds)` | Sets `list<string>` of content IDs. |
| `contentType(?string)` / `contentName(?string)` | Sets content metadata. |
| `searchTerm(?string)` / `orderId(?string)` | Sets search string or order reference. |
| `customer(?CustomerData $customer)` | Attaches customer identity and tracking cookies. |
| `customParameters(array $parameters)` | Adds extra provider parameters. |
| `drivers(array $drivers)` | Replaces default drivers for this call only (deduplicated; empty throws `InvalidDriverSelectionException`). |
| `for(Driver $driver)` | Shorthand for `drivers([$driver])`. |
| `destination(Driver $driver, string $destination)` | Overrides destination for one driver. |
| `destinations(array $destinations)` | Overrides destinations via `['driver' => 'destination']`. |
| `via(array $methods)` | Replaces delivery methods (empty throws `InvalidDriverSelectionException`). |
| `toBrowser()` / `toServer()` / `toBoth()` | Selects delivery channel(s); `->toBrowser()->toServer()` selects both. |
| `deferBrowser()` | Marks browser delivery to be flashed across redirect while keeping server delivery immediate. |
| `queued()` / `sync()` | Overrides queue policy for this call only. |
| `payload()` | Builds the immutable `ConversionPayload` without dispatching. |
| `dispatch()` (alias `send()`) | Executes the tracking operation and returns `DispatchReport`. |
| `defer()` (alias `flash()`) | Defers browser delivery only to session flash and returns `DispatchReport`. |

### Per-Operation Overrides

Overrides apply only to the current call, never mutate `config('mix-pixel')`, and never leak into sibling tracking calls:

```php
use MixCode\MixPixel\Core\Enums\Driver;

MixPixel::track(ConversionEvent::Lead)
    ->drivers([Driver::Facebook]) // or ->for(Driver::Facebook)
    ->destination(Driver::Facebook, 'staging')
    ->toServer()
    ->dispatch();

// Subsequent calls still use configured defaults (Facebook + TikTok, production).
MixPixel::track(ConversionEvent::Purchase, value: 100.0, currency: 'EGP')
    ->toServer()
    ->dispatch();
```

### Inspecting Results & Reports

```php
$report = MixPixel::track(ConversionEvent::Purchase, value: 1200.0, currency: 'EGP')
    ->toBoth()
    ->dispatch();

$report->hasFailures();                  // bool
$report->allSucceeded();                 // bool
$report->isSuccessful();                 // bool (! hasFailures())
$report->forDriver(Driver::Facebook);    // list<DeliveryResult>
$report->forMethod(DeliveryMethod::Server);
$report->toDiagnosticArray();            // Safe summary with zero secrets/PII
```

---

## Facebook (Meta) Driver

- **Browser:** Renders Meta `fbevents.js` once per unique pixel ID (`fbq('init', pixelId)`), with optional `auto_page_view`. Uses `fbq('track'|'trackCustom', ...)` for a single pixel and `fbq('trackSingle'|'trackSingleCustom', pixelId, ...)` when multiple Facebook pixels are configured. Passes `{eventID}` for deduplication with Conversions API.
- **Server:** Sends `POST {base_url}/{api_version}/{pixel_id}/events` (default `https://graph.facebook.com/v23.0/...`) with `Authorization: Bearer {access_token}` header (never in the query string).
- **User Data Hashing:** Hashes `em`, `ph`, `fn`, `ln`, `ct`, `st`, `zp`, `country`, and `external_id` as single-element lowercase SHA-256 arrays; keeps `client_ip_address`, `client_user_agent`, `fbc`, and `fbp` plaintext.
- **Meta Test Events:** Copy your code from **Events Manager → Test Events** into `MIX_PIXEL_FACEBOOK_TEST_EVENT_CODE` and set `MIX_PIXEL_FACEBOOK_TEST_EVENTS_ENABLED=true`. If enabled with an empty code, the driver returns `DeliveryStatus::InvalidConfiguration` (`missing_test_event_code`) without calling HTTP. Always set `MIX_PIXEL_FACEBOOK_TEST_EVENTS_ENABLED=false` before production.

---

## TikTok Driver

- **Browser:** Renders a guarded TikTok Pixel loader (`analytics.tiktok.com`) once per page, calls `ttq.load(pixelId)` once per unique pixel ID, and emits `ttq.instance(pixelId).track(eventName, properties, {event_id})`.
- **Server:** Sends `POST {base_url}/{api_version}/event/track/` (default `https://business-api.tiktok.com/open_api/v1.3/event/track/`) with `Access-Token` header.
- **User Data Hashing:** Hashes `email`, `phone`, and `external_id` as lowercase SHA-256 strings; keeps `ip`, `user_agent`, `ttp`, and `ttclid` plaintext. Includes `page: {url, referrer}` when present.
- **Strict Success Check:** Counts as `DeliveryStatus::Delivered` **only** when HTTP status is 2xx **and** JSON `code === 0`.
- **Unsupported Sources:** `EventSource::Other` is not supported by TikTok Events API and returns `DeliveryStatus::Unsupported` (`unsupported_event_source`) without making an HTTP call.
- **Test Events:** Scoped per destination and validated identically to Facebook.

---

## Browser Scripts & Deferred Events

Base scripts (`<x-mix-pixel::scripts />`) **only** initialize pixels (`fbq('init', pixelId)` / `ttq.load(pixelId)`) — never bare un-deduplicated `PageView` calls.

### Automatic `PageView` (Opt-Out, Shared `event_id`)

By default, rendering `<x-mix-pixel::events />` automatically dispatches **one** `ConversionEvent::PageView` sharing the **exact same `event_id`** across Browser (`eventID` / `event_id`) and Server (Meta CAPI / TikTok Events API). It skips automatically if you already tracked `ConversionEvent::PageView` manually during the same request.

Opt out at any level:
- **Globally:** `MIX_PIXEL_AUTO_PAGE_VIEW=false` (or `mix-pixel.auto_page_view.enabled = false`)
- **Per driver:** `MIX_PIXEL_FACEBOOK_AUTO_PAGE_VIEW=false` / `MIX_PIXEL_TIKTOK_AUTO_PAGE_VIEW=false`
- **Per request:** `MixPixel::withoutAutoPageView();` (re-enable with `MixPixel::withAutoPageView();`)

Register the explicit middleware alias on web routes where deferred events should be restored. It is **not** globally registered, so stateless/API routes remain unaffected:

```php
Route::middleware(['web', 'mix-pixel.restore-deferred'])->group(function () {
    // Pages rendering the Blade layout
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

Flash events across redirects while preserving insertion order, event IDs, sources, and driver/destination selections:

```php
// Browser-only deferred event (customer PII is stripped before session storage)
MixPixel::track(ConversionEvent::Lead)
    ->defer(); // alias: ->flash()

// Immediate server delivery + deferred browser pixel on redirect (same eventId)
MixPixel::track(ConversionEvent::Purchase, value: 1200.00, currency: 'EGP')
    ->eventId($order->tracking_id)
    ->customer($customer)
    ->deferBrowser()
    ->toServer()
    ->dispatch();
```

Deferred events are consumed **once** by `mix-pixel.restore-deferred` and cleared so reloads never re-fire them. If no session is attached, `missing_session` controls whether MixPixel returns `DeliveryStatus::Skipped` (`'skip'`, default) or throws `MissingSessionException` (`'throw'`).

> **Note:** Session flash is a short-lived browser handoff across redirects, not durable server delivery.

---

## Queues, Retries & Lifecycle Events

Server delivery runs synchronously by default. Enable queuing globally (`MIX_PIXEL_QUEUE_ENABLED=true`) or per event:

```php
MixPixel::track(ConversionEvent::Purchase, value: 1200.00, currency: 'EGP')
    ->queued() // or ->sync()
    ->toServer()
    ->dispatch();
```

- Queued dispatches return `DeliveryStatus::Queued` — **never** `DeliveryStatus::Delivered`.
- If the resolved Laravel queue connection uses the `sync` driver (e.g., `QUEUE_CONNECTION=sync`), MixPixel executes server delivery inline automatically so transient failures never throw uncaught exceptions into user requests.
- `SendServerConversionJob` serializes only `payloadData` (array), `driverValue` (string), `destinationName` (string), `tries`, and `backoffSeconds` — never access tokens, SDK objects, or service instances.
- Fresh `DestinationConfig` credentials are resolved at job execution time, preserving the exact `eventId` across retries.
- Transient failures (HTTP `429`/5xx, connection timeouts, TikTok rate-limit/5xx codes) throw `TransientDeliveryException` for bounded retry using `queue.tries` and `queue.backoff`.
- Permanent failures (HTTP 4xx except `429`, `InvalidConfiguration`, `Unsupported`) call `$this->fail()` immediately without retrying.

**Emitted Laravel Events:**
- `MixCode\MixPixel\Laravel\Events\ConversionDispatched` (`DispatchReport $report`)
- `MixCode\MixPixel\Laravel\Events\ServerDeliveryCompleted` (`DeliveryResult $result` — only on `Delivered`)
- `MixCode\MixPixel\Laravel\Events\ServerDeliveryFailed` (`DeliveryResult $result` — only on failure or `Unsupported`)

---

## Identity & Privacy

- Raw PII (`email`, `phone`, `firstName`, `lastName`, `city`, `state`, `postalCode`, `country`, `externalId`) is normalized and SHA-256 hashed inside each driver by `IdentityHasher`.
- Pass already-hashed SHA-256 values via `IdentityHash::sha256($hex)` to prevent double hashing.
- `ConversionPayload::forDeferredBrowser()` sets `customer` to `null` before storing deferred events in session flash.
- `CustomerData::redactedSummary()` returns only populated field names, never values.
- Inline browser payloads are encoded via `SafeJsonEncoder` (`JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR`) to prevent XSS.
- Access tokens are sent only in HTTP headers, never placed in URLs, never printed by `mix-pixel:diagnose`, and redacted from error messages.
- Hashing does not automatically make personal data anonymous; the host application remains responsible for consent, lawful basis, and privacy compliance.

### `CustomerData` & Request Context (Auto-Fetched vs Manual Override)

During HTTP requests, MixPixel **automatically** populates the authenticated user's `email` / `externalId` (when `MIX_PIXEL_AUTO_IDENTIFY_USER=true`, default) and all 6 request-context fields (when `MIX_PIXEL_AUTO_REQUEST_CONTEXT=true`, default). You only need to pass them manually when overriding a value or tracking outside an HTTP request (webhooks, queued listeners, console commands):

| `CustomerData` Parameter | Auto-Fetched From | Meta (`user_data`) | TikTok (`user`) | Hashed? |
| --- | --- | --- | --- | --- |
| `clientIpAddress` | `request()->ip()` | `client_ip_address` | `ip` | No (plaintext) |
| `clientUserAgent` | `request()->userAgent()` | `client_user_agent` | `user_agent` | No (plaintext) |
| `fbp` | `request()->cookie('_fbp')` | `fbp` | — | No (plaintext) |
| `fbc` | `request()->cookie('_fbc')` | `fbc` | — | No (plaintext) |
| `ttp` | `request()->cookie('_ttp')` | — | `ttp` | No (plaintext) |
| `ttclid` | `request()->query('ttclid')` | — | `ttclid` | No (plaintext) |

Explicit values passed to `CustomerData` always win; any omitted (`null`) fields are still auto-filled from the current request and authenticated user:

```php
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Facades\MixPixel;

MixPixel::track(ConversionEvent::Purchase, value: 1200.00, currency: 'EGP')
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
    ->dispatch();
```

---

## Extending with Custom Drivers

Implement `DriverContract` plus `BrowserDriver` and/or `ServerDriver`, then register the driver via `MixPixel::registerDriver($driver)` or `DriverRegistry::register($driver)` in a service provider. Core dispatches through contracts and returns `DeliveryStatus::Unsupported` when an unimplemented channel is requested.

---

## Diagnostics

Inspect global switches, defaults, queue mode, and per-driver/per-destination readiness without printing tokens or Test Event codes:

```bash
php artisan mix-pixel:diagnose
```

---

## Testing

Use `MixPixel::fake()` in your application tests to avoid live API requests:

```php
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Facades\MixPixel;

$fake = MixPixel::fake();

// Execute code under test...

$fake->assertTrackedCount(1)
    ->assertTracked(ConversionEvent::Purchase, fn (ConversionPayload $p): bool => $p->value === 1200.0)
    ->assertNotTracked(ConversionEvent::Lead)
    ->assertDeferred(ConversionEvent::Purchase)
    ->assertSentToDriver(Driver::Facebook, ConversionEvent::Purchase)
    ->assertEventId('ord-1001');
```

Available helpers: `assertTracked()`, `assertNotTracked()`, `assertNothingTracked()`, `assertTrackedCount()`, `assertDeferred()`, `assertSentToDriver()`, `assertEventId()`, and `recorded()`.

Run this package's quality suite:

```bash
composer test
composer analyse
vendor/bin/pint --test
```

---

## Laravel Boost

This package ships built-in third-party [Laravel Boost](https://laravel.com/docs/boost) guidelines and agent skills under `resources/boost/`:

- **Guideline:** `resources/boost/guidelines/core.blade.php` — concise guardrails, typed API rules, and canonical tracking snippet.
- **Skills:**
  - `mix-pixel-development` — configuration, tracking, Meta/TikTok mappings (`references/providers-and-mapping.md`), Blade components, deferred redirects, queues, and custom drivers.
  - `mix-pixel-testing` — `MixPixel::fake()`, `Http::fake()` (Meta & TikTok `code === 0`), `Queue::fake()`, redirect lifecycle, and privacy/XSS assertions.

When your application uses `laravel/boost`, run:

```bash
php artisan boost:install
# or after updating dependencies
php artisan boost:update
```

---

## Documentation Index

- [`docs/SPECIFICATION.md`](docs/SPECIFICATION.md) — Complete v1.0.0 contract and scope
- [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) — Layering, files, and boundaries
- [`docs/PUBLIC_API.md`](docs/PUBLIC_API.md) — Enums, DTOs, exceptions, and contracts
- [`docs/CONFIGURATION.md`](docs/CONFIGURATION.md) — Config keys and `config:cache` safety
- [`docs/DRIVERS.md`](docs/DRIVERS.md) — Driver contract and extension point
- [`docs/FACEBOOK.md`](docs/FACEBOOK.md) — Meta Pixel, Conversions API, and Test Events
- [`docs/TIKTOK.md`](docs/TIKTOK.md) — TikTok Pixel and Events API v1.3
- [`docs/DEFERRED_EVENTS.md`](docs/DEFERRED_EVENTS.md) — Session flash redirect lifecycle and Blade components
- [`docs/QUEUES_AND_RETRIES.md`](docs/QUEUES_AND_RETRIES.md) — Jobs, retries, backoff, and events
- [`docs/IDENTITY_AND_PRIVACY.md`](docs/IDENTITY_AND_PRIVACY.md) — Hashing, PII minimization, and redaction
- [`docs/TESTING.md`](docs/TESTING.md) — `FakeConversionTracker` and test suite conventions
- [`docs/BOOST.md`](docs/BOOST.md) — Laravel Boost third-party guidelines and skills

---

## License

The MIT License (MIT). Please see [LICENSE.md](LICENSE.md) for more information.

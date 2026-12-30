# Providers, Mapping, Hashing, and Queues

Reference guide for `mix-pixel-development`.

## ConversionEvent Mapping

| `ConversionEvent` Case | Backing Value | Facebook (Meta) | TikTok |
| --- | --- | --- | --- |
| `PageView` | `page_view` | `PageView` | `PageView` |
| `ViewContent` | `view_content` | `ViewContent` | `ViewContent` |
| `Search` | `search` | `Search` | `Search` |
| `Lead` | `lead` | `Lead` | `SubmitForm` |
| `CompleteRegistration` | `complete_registration` | `CompleteRegistration` | `CompleteRegistration` |
| `AddToCart` | `add_to_cart` | `AddToCart` | `AddToCart` |
| `InitiateCheckout` | `initiate_checkout` | `InitiateCheckout` | `InitiateCheckout` |
| `Purchase` | `purchase` | `Purchase` | `CompletePayment` |

Custom events use `MixCode\MixPixel\Core\Data\CustomEvent::make(string $name)` (validated against `/^[A-Za-z][A-Za-z0-9 _-]{0,49}$/`, throws `MixCode\MixPixel\Core\Exceptions\InvalidEventNameException`).

## EventSource Mapping

| `EventSource` Case | Meta `action_source` | TikTok `event_source` |
| --- | --- | --- |
| `Website` | `website` | `web` |
| `App` | `app` | `app` |
| `Email` | `email` | `crm` |
| `PhoneCall` | `phone_call` | `offline` |
| `Chat` | `chat` | `crm` |
| `PhysicalStore` | `physical_store` | `offline` |
| `SystemGenerated` | `system_generated` | `crm` |
| `BusinessMessaging` | `business_messaging` | `crm` |
| `Other` | `other` | Unsupported (`DeliveryStatus::Unsupported`, `unsupported_event_source`) |

## Identity Hashing (`IdentityHasher` / `CustomerData`)

Pass raw strings or pre-hashed `MixCode\MixPixel\Core\Data\IdentityHash::sha256($hex)` to avoid double hashing.

- **Facebook (`user_data`):**
  - SHA-256 hashed single-element lowercase arrays: `em`, `ph`, `fn`, `ln`, `ct`, `st`, `zp`, `country`, `external_id`.
  - Plaintext: `client_ip_address`, `client_user_agent`, `fbc`, `fbp`.
- **TikTok (`user`):**
  - SHA-256 hashed lowercase strings: `email`, `phone`, `external_id`.
  - Plaintext: `ip`, `user_agent`, `ttp`, `ttclid`.

Inline browser payloads are encoded via `MixCode\MixPixel\Core\Support\SafeJsonEncoder` (`JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR`).

## Server HTTP Contracts & Test Events

- **Facebook Conversions API:** `POST {base_url}/{api_version}/{pixel_id}/events` (default `https://graph.facebook.com`, `v23.0`), header `Authorization: Bearer {access_token}`. Never send tokens in query strings.
- **TikTok Events API:** `POST {base_url}/{api_version}/event/track/` (default `https://business-api.tiktok.com/open_api`, `v1.3`), header `Access-Token: {access_token}`. Counts as `Delivered` only when HTTP 2xx **and** JSON `code === 0`.
- **Test Events:** Scoped per destination under `drivers.{driver}.destinations.{name}.test_events`. Root `test_event_code` is sent only when `enabled === true` with a non-empty `event_code`; enabled with a blank code returns `DeliveryStatus::InvalidConfiguration` (`missing_test_event_code`) with zero HTTP requests.

## Browser Script Behavior

- **Facebook:** Loads `fbevents.js` once per page with `fbq('init', pixelId)` only (no bare `fbq('track', 'PageView')`). Uses `fbq('track'|'trackCustom', ..., {eventID})` for one pixel and `fbq('trackSingle'|'trackSingleCustom', pixelId, ..., {eventID})` when multiple pixels are enabled.
- **TikTok:** Loads `analytics.tiktok.com` once per page with a loader guard and `ttq.load(pixelId)` only (no bare `ttq.instance(...).page()`). Emits `ttq.instance(pixelId).track(eventName, properties, {event_id})`.
- **Auto `PageView`:** Dispatched once during `<x-mix-pixel::events />` with a shared `event_id` across Browser and Server (skipped automatically if `ConversionEvent::PageView` was already tracked manually). Opt out via `mix-pixel.auto_page_view.enabled = false`, per-driver `auto_page_view = false`, or `MixPixel::withoutAutoPageView()`.
- **Authenticated User & Request Context:** `MixCode\MixPixel\Laravel\Support\AuthenticatedUserCustomerResolver` automatically merges hashed `em`/`email` and `external_id` from the authenticated user (unless `mix-pixel.identity.auto_resolve_authenticated_user` is `false`), plus `clientIpAddress`, `clientUserAgent`, `_fbp`, `_fbc`, `_ttp`, and `ttclid` from the current request (unless `mix-pixel.identity.auto_resolve_request_context` is `false`). Explicit `CustomerData` values always take precedence:

```php
use MixCode\MixPixel\Core\Data\CustomerData;

$customer = new CustomerData(
    clientIpAddress: request()->ip(),
    clientUserAgent: request()->userAgent(),
    fbp: request()->cookie('_fbp'),
    fbc: request()->cookie('_fbc'),
    ttp: request()->cookie('_ttp'),
    ttclid: request()->query('ttclid'),
);
```

## Queues, Retries & Events

- `config('mix-pixel.queue.enabled')` defaults to `false` (synchronous). Opt in globally or per call with `->queued()` / `->sync()`. When the resolved Laravel queue connection uses the `sync` driver, MixPixel runs `$driver->send()` directly instead of dispatching `SendServerConversionJob`.
- `MixCode\MixPixel\Laravel\Jobs\SendServerConversionJob` serializes only `payloadData`, `driverValue`, `destinationName`, `tries`, and `backoffSeconds` (zero tokens or service instances).
- Transient failures (HTTP `429`/5xx, connection timeouts, TikTok `40100`/`5xxxx`) throw `MixCode\MixPixel\Core\Exceptions\TransientDeliveryException` for bounded retry.
- Permanent failures (HTTP 4xx except `429`, `InvalidConfiguration`, `Unsupported`) call `$this->fail()` without retrying.
- Emitted Laravel events:
  - `MixCode\MixPixel\Laravel\Events\ConversionDispatched` (`DispatchReport $report`)
  - `MixCode\MixPixel\Laravel\Events\ServerDeliveryCompleted` (`DeliveryResult $result` — only on `Delivered`)
  - `MixCode\MixPixel\Laravel\Events\ServerDeliveryFailed` (`DeliveryResult $result` — only on failure or `Unsupported`)

## Missing Session Policy

When `defer()` or `deferBrowser()` runs without an attached session:
- `mix-pixel.deferred.missing_session = 'skip'` (default): returns `DeliveryStatus::Skipped` (`errorCode: 'missing_session'`).
- `mix-pixel.deferred.missing_session = 'throw'`: throws `MixCode\MixPixel\Core\Exceptions\MissingSessionException`.

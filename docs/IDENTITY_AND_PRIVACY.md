# Identity and Privacy

- **Version added:** v1.0.0
- **Status:** active

## Summary
Describes how `mix-code/mix-pixel` represents customer identity fields, handles pre-hashed SHA-256 digests, minimizes PII in browser and deferred session payloads, and prevents secret or PII leakage in diagnostics.

## Input
- `CustomerData` accepts optional `string|IdentityHash|null` for PII fields (`email`, `phone`, `firstName`, `lastName`, `city`, `state`, `postalCode`, `country`, `externalId`).
- Non-hashed technical context fields (`clientIpAddress`, `clientUserAgent`, `fbp`, `fbc`, `ttp`, `ttclid`) are typed as `?string`.

## Output
- `CustomerData::redactedSummary()` returns only the list of populated field names — never values.
- `ConversionPayload::forDeferredBrowser()` sets `customer` to `null` before storing deferred events in Laravel session flash.
- `DeliveryResult::toDiagnosticArray()` and `DispatchReport::toDiagnosticArray()` exclude tokens, access credentials, and customer identity payloads.

## Flow
1. Host supplies raw strings or `IdentityHash::sha256($hex)` in `CustomerData`.
2. For deferred browser tracking, `forDeferredBrowser()` strips `customer` completely before session storage.
3. For server delivery, each driver normalizes and hashes only the fields required by its API (added in Stages 3, 5, and 6).

## Files
- `src/Core/Data/IdentityHash.php` - Enforces lowercase 64-char hex SHA-256 format.
- `src/Core/Data/CustomerData.php` - Holds raw or pre-hashed identity values and supports safe serialization and `redactedSummary()`.
- `src/Core/Data/ConversionPayload.php` - Implements `forDeferredBrowser()` PII stripping.
- `src/Core/Data/DeliveryResult.php` - Implements secret-free `toDiagnosticArray()`.

## What it touches
- Host application remains responsible for lawful basis, consent, retention, and privacy notices; hashing does not automatically make personal data anonymous.

## Tests
- `tests/Unit/Core/ValueObjectsTest.php` - Verifies `IdentityHash` validation and `CustomerData::redactedSummary()`.
- `tests/Unit/Core/ConversionPayloadSerializationTest.php` - Verifies `forDeferredBrowser()` strips `customer` PII without mutating the original payload.

## Request Context Parameters (Auto-Fetched vs Manual Override)

When `mix-pixel.identity.auto_resolve_request_context` is `true` (default), `AuthenticatedUserCustomerResolver` populates these fields from the current HTTP request automatically. Pass them explicitly in `CustomerData` only to override a value or when tracking outside an HTTP request (webhooks, jobs, commands):

| `CustomerData` Parameter | Auto-Fetched From | Meta (`user_data`) | TikTok (`user`) |
| --- | --- | --- | --- |
| `clientIpAddress` | `request()->ip()` | `client_ip_address` | `ip` |
| `clientUserAgent` | `request()->userAgent()` | `client_user_agent` | `user_agent` |
| `fbp` | `request()->cookie('_fbp')` | `fbp` | — |
| `fbc` | `request()->cookie('_fbc')` | `fbc` | — |
| `ttp` | `request()->cookie('_ttp')` | — | `ttp` |
| `ttclid` | `request()->query('ttclid')` | — | `ttclid` |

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

## Notes
- Changed in v1.3.0: Added automatic request-context resolution (`clientIpAddress`, `clientUserAgent`, `_fbp`, `_fbc`, `_ttp`, `ttclid`) and documented explicit `CustomerData` overrides.
- When `mix-pixel.identity.auto_resolve_authenticated_user` is enabled (default `true`), `AuthenticatedUserCustomerResolver` automatically fills missing `email` (`em`/`email`) and `externalId` (`external_id`) from the authenticated Laravel user.
- When `mix-pixel.identity.auto_resolve_request_context` is enabled (default `true`), `AuthenticatedUserCustomerResolver` also automatically fills missing `clientIpAddress`, `clientUserAgent`, `fbp` (`_fbp` cookie), `fbc` (`_fbc` cookie), `ttp` (`_ttp` cookie), and `ttclid` (`ttclid` query param) from the current request. Explicit `CustomerData` values always take precedence, and deferred browser flash storage continues to strip `customer` to `null`.
- Never log raw email, phone, names, addresses, access tokens, or full identity payloads.

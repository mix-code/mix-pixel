# Changelog

All notable changes to `mix-pixel` will be documented in this file.

## v1.3.1 - 2026-12-30

### Documentation
- Clarified `CustomerData` request-context parameters (`clientIpAddress`, `clientUserAgent`, `fbp`, `fbc`, `ttp`, `ttclid`) with auto-fetch source tables and manual override examples in `README.md`, `docs/IDENTITY_AND_PRIVACY.md`, and `resources/boost/skills/mix-pixel-development/references/providers-and-mapping.md`.

## v1.3.0 - 2026-12-30

### Added
- Automatic request-context enrichment in `AuthenticatedUserCustomerResolver` (`MIX_PIXEL_AUTO_REQUEST_CONTEXT=true`): fills missing `clientIpAddress`, `clientUserAgent`, `fbp` (`_fbp`), `fbc` (`_fbc`), `ttp` (`_ttp`), and `ttclid` (`ttclid` query param) from the current HTTP request while letting explicit `CustomerData` values override them.
- Packagist badges (version, total downloads, PHP version, license) in `README.md`.

### Removed
- Removed `.github/workflows/` GitHub Actions files and status badges.

## v1.2.0 - 2026-12-30

### Added
- Opt-out automatic `PageView` enabled by default (`MIX_PIXEL_AUTO_PAGE_VIEW=true`) dispatching a single `ConversionEvent::PageView` during `<x-mix-pixel::events />` with a shared `event_id` across Browser and Server (Meta CAPI + TikTok Events API). Opt out globally, per driver (`drivers.*.auto_page_view`), or per request via `MixPixel::withoutAutoPageView()` / `withAutoPageView()`. Automatically skips when `ConversionEvent::PageView` was already manually tracked in the same request.
- Automatic authenticated user identity enrichment (`AuthenticatedUserCustomerResolver`, `CustomerDataResolver`, `CustomerData::mergeDefaults()`), filling missing `email` (`em`/`email`) and `externalId` (`external_id`) from the authenticated Laravel user by default (opt out via `MIX_PIXEL_AUTO_IDENTIFY_USER=false`). Explicit `CustomerData` fields always take precedence, and deferred browser flash storage continues to strip `customer` to `null`.
- Automatic fallback to direct synchronous delivery in `LaravelServerDeliveryTransport` when the resolved Laravel queue connection uses the `sync` driver, preventing uncaught `TransientDeliveryException` errors in web requests and returning real `Delivered`/`Failed` outcomes.
- `tests/Feature/AutoPageViewAndAuthIdentityTest.php` and sync queue fallback tests in `tests/Feature/QueuedServerDeliveryTest.php`.

### Changed
- Removed bare un-deduplicated `fbq('track', 'PageView');` and `ttq.instance(...).page();` calls from browser base scripts; base scripts now strictly initialize pixels.

## v1.1.0 - 2026-12-30

### Added
- Built-in Laravel Boost third-party package guideline (`resources/boost/guidelines/core.blade.php`) with core guardrails, Artisan command cues, and canonical tracking snippet.
- Built-in Laravel Boost agent skills under `resources/boost/skills/`:
  - `mix-pixel-development` (with `references/providers-and-mapping.md` covering Meta/TikTok mappings, hashing, HTTP contracts, Test Events, queues, and lifecycle events).
  - `mix-pixel-testing` (covering `MixPixel::fake()`, `Http::fake()`, `Queue::fake()`, redirect lifecycle, and privacy/XSS safety).
- `docs/BOOST.md` and Laravel Boost section in `README.md`.
- `tests/Feature/BoostIntegrationTest.php` verifying guideline rendering, skill discovery, valid FQCN references, and `.gitattributes` packaging safety.

## v1.0.0 - 2026-12-29

### Added
- Provider-independent Core with string-backed enums (`Driver`, `ConversionEvent`, `EventSource`, `DeliveryMethod`, `DeliveryStatus`), immutable DTOs, `CustomEvent`, `IdentityHash`, `IdentityHasher`, `SafeJsonEncoder`, and `CoreDispatcher`.
- Centralized `config:cache`-safe `config/mix-pixel.php` with deterministic defaults resolver and immutable per-operation overrides (`drivers()`, `for()`, `destination()`, `destinations()`, `via()`, `toBrowser()`, `toServer()`, `toBoth()`).
- First-class deferred browser events across redirects via `SessionDeferredEventStore` (PII stripped, append-safe, one-time consumption), explicit `mix-pixel.restore-deferred` middleware, and Blade components (`<x-mix-pixel::scripts />`, `<x-mix-pixel::events />`).
- Internal Facebook (Meta) driver supporting Meta Pixel and Conversions API (`v23.0`, Bearer auth header, per-destination Test Events, identity hashing, custom/standard events, all 9 action sources).
- Internal TikTok driver supporting TikTok Pixel and Events API (`v1.3`, `Access-Token` header, strict `code === 0` validation, explicit `EventSource::Other` unsupported outcome, per-destination Test Events).
- Opt-in queued server delivery (`SendServerConversionJob`, `TransientDeliveryException`) with secret-free serialization, bounded retries/backoff, and Laravel lifecycle events (`ConversionDispatched`, `ServerDeliveryCompleted`, `ServerDeliveryFailed`).
- Secret-free `php artisan mix-pixel:diagnose` command and `MixPixel::fake()` (`FakeConversionTracker`) testing harness.
- Full documentation suite under `docs/`.

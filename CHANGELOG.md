# Changelog

All notable changes to `mix-pixel` will be documented in this file.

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

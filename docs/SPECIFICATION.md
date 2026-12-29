# Specification (v1.0.0)

- **Version added:** v1.0.0
- **Status:** active

## Summary
Complete implemented specification for `mix-code/mix-pixel` — a single Composer package shipping a provider-independent Core alongside internal Facebook (Meta) and TikTok drivers for browser and server conversion tracking.

## Input
- PHP `^8.4` (`8.4`, `8.5`), Laravel `^11.0 || ^12.0 || ^13.0`, `spatie/laravel-package-tools` `^1.16`.
- Published config `config/mix-pixel.php` with environment-backed credentials and `config:cache`-safe scalar defaults.
- Typed fluent API through `MixPixel::track(ConversionEvent|CustomEvent $event, ?float $value = null, ?string $currency = null)`.

## Output
- `DispatchReport` containing explicit `DeliveryResult` entries (`Delivered`, `Collected`, `Deferred`, `Queued`, `Skipped`, `Failed`, `Unsupported`, `InvalidConfiguration`).
- Deduplicated, XSS-safe browser scripts via `<x-mix-pixel::scripts />` and `<x-mix-pixel::events />`.
- Server HTTP POST calls via Laravel's HTTP Client (Meta Graph API `v23.0` Bearer auth; TikTok Events API `v1.3` `Access-Token` + strict `code === 0`).
- Optional queued delivery via `SendServerConversionJob` with secret-free payload serialization and bounded retries.
- Lifecycle events: `ConversionDispatched`, `ServerDeliveryCompleted`, `ServerDeliveryFailed`.
- Diagnostics via `php artisan mix-pixel:diagnose` and testing via `MixPixel::fake()`.

## Flow
1. Host calls `MixPixel::track(...)` inheriting centralized defaults or supplying per-operation immutable overrides (`drivers()`, `for()`, `destination()`, `destinations()`, `via()`, `toBrowser()`, `toServer()`, `toBoth()`, `deferBrowser()`, `queued()`, `sync()`).
2. `CoreDispatcher` resolves destinations and dispatches through `BrowserDriver` / `ServerDriver` contracts.
3. Deferred browser events strip customer PII, survive redirects via Laravel session flash, and are restored once by the opt-in `mix-pixel.restore-deferred` middleware.
4. Server events execute synchronously by default or via `SendServerConversionJob` when queued.

## Files
- `src/Core/` - Enums, exceptions, immutable DTOs, contracts, `IdentityHasher`, `SafeJsonEncoder`, `UuidEventIdGenerator`, `DefaultsResolver`, `DestinationResolver`, `ConversionBuilder`, `InMemoryDriverRegistry`, `BrowserEventCollector`, `CoreDispatcher`.
- `src/Drivers/Facebook/` - Meta Pixel renderer, Conversions API client, mappers, `FacebookDriver`.
- `src/Drivers/TikTok/` - TikTok Pixel renderer, Events API v1.3 client, mappers, `TikTokDriver`.
- `src/Laravel/` - `ConfigRepositoryAdapter`, `SessionDeferredEventStore`, `BrowserScriptRenderer`, `RestoreDeferredConversions`, Blade components, `LaravelServerDeliveryTransport`, `SendServerConversionJob`, events.
- `src/Testing/` - `FakeConversionTracker`, `RecordedConversion`.
- `src/Commands/DiagnoseCommand.php` - `mix-pixel:diagnose`.
- `src/MixPixel.php`, `src/Facades/MixPixel.php`, `src/MixPixelServiceProvider.php`.

## What it touches
- Zero external advertising SDK dependencies.
- Zero database tables or migrations in v1.0.0.
- Persistent outbox/delivery history is out of scope for v1.0.0.

## Tests
- `tests/ArchTest.php` - Architectural isolation and enum backing checks.
- `tests/Feature/MultiDriverHardeningTest.php` - End-to-end dual-driver, override isolation, source/delivery independence, checkout redirect, and privacy/XSS audit.
- Full suite covers 10+ unit and feature test files under `tests/`.

## Notes
- See individual feature docs under `docs/`: `ARCHITECTURE.md`, `PUBLIC_API.md`, `CONFIGURATION.md`, `DRIVERS.md`, `FACEBOOK.md`, `TIKTOK.md`, `DEFERRED_EVENTS.md`, `QUEUES_AND_RETRIES.md`, `IDENTITY_AND_PRIVACY.md`, `TESTING.md`.

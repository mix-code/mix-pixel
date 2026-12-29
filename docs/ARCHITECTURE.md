# Architecture

- **Version added:** v1.0.0
- **Status:** active

## Summary
`mix-code/mix-pixel` is a provider-independent Laravel conversion tracking package shipping a typed Core plus internal Facebook and TikTok drivers inside a single Composer package. The package owns tracking, normalization, hashing, browser rendering, server dispatch, deferred session handoff, and opt-in queueing — never host business state.

## Input
- Published configuration in `config/mix-pixel.php` (stored as `config:cache`-safe scalar/array values).
- Typed tracking calls from host applications through the `MixPixel` Facade or `ConversionTracker` contract.

## Output
- Structured `DispatchReport` / `DeliveryResult` outcomes distinguishing delivered, collected, deferred, queued, skipped, failed, unsupported, and invalid configuration states.
- Safe Blade script output for browser pixels and HTTP requests via Laravel's HTTP Client for server APIs.

## Flow
1. Host application configures `config/mix-pixel.php` and environment variables.
2. Host invokes `MixPixel::track(...)` using typed enums (`Driver`, `ConversionEvent`, `EventSource`, `DeliveryMethod`) or `CustomEvent`.
3. Laravel boundary resolves configuration into typed Core value objects.
4. Core dispatches through driver capability contracts (`BrowserDriver`, `ServerDriver`) with zero knowledge of concrete providers.

## Files
- `config/mix-pixel.php` - Centralized `config:cache`-safe configuration schema (`enabled`, `defaults`, `deferred`, `queue`, `http`, `drivers`).
- `src/MixPixelServiceProvider.php` - Spatie `PackageServiceProvider` registering config, views, bindings, drivers, middleware alias, Blade components, events, and diagnostics.
- `src/MixPixel.php` & `src/Facades/MixPixel.php` - Public entrypoint and Facade (`MixPixel::fake()`).
- `src/Commands/DiagnoseCommand.php` - Secret-free `mix-pixel:diagnose` Artisan command.
- `src/Core/` - Provider-independent enums, exceptions, immutable DTOs, contracts, `IdentityHasher`, `SafeJsonEncoder`, `UuidEventIdGenerator`, `DefaultsResolver`, `DestinationResolver`, `ConversionBuilder`, `InMemoryDriverRegistry`, `BrowserEventCollector`, and `CoreDispatcher`.
- `src/Drivers/Facebook/` - Meta Pixel renderer, Conversions API client, mappers, and `FacebookDriver`.
- `src/Drivers/TikTok/` - TikTok Pixel renderer, Events API v1.3 client, mappers, and `TikTokDriver`.
- `src/Laravel/` - `ConfigRepositoryAdapter`, `SessionDeferredEventStore`, `BrowserScriptRenderer`, `RestoreDeferredConversions`, Blade components, `LaravelServerDeliveryTransport`, `SendServerConversionJob`, and events (`ConversionDispatched`, `ServerDeliveryCompleted`, `ServerDeliveryFailed`).
- `src/Testing/` - `FakeConversionTracker` and `RecordedConversion`.
- `phpstan.neon.dist` - Larastan level 5 configuration covering `src` and `config` (`configDirectories: [config]`).
- `.github/workflows/run-tests.yml` - CI matrix aligned with PHP `8.4`/`8.5` and Laravel `12.*`/`13.*`.

## What it touches
- `spatie/laravel-package-tools` for package discovery, config merging/publishing, and view loading.
- Zero database tables or migrations in v1.0.0.
- Zero third-party advertising SDK dependencies.

## Tests
- `tests/Feature/ServiceProviderBootstrapTest.php` - Verifies service provider registration, default config schema, and `mix-pixel-config` publish tag.

## Notes
- Layering and concrete Core/Driver/Laravel classes are updated as Stages 2–8 complete.
- Persistent delivery outbox / history is intentionally excluded from v1.0.0.

# Deferred Events

- **Version added:** v1.0.0
- **Status:** active

## Summary
First-class support for flashing browser conversion events across HTTP redirects using Laravel session flash, preserving insertion order, event IDs, sources, and driver/destination selections while stripping customer PII.

## Input
- Host calls `->defer()` (alias `->flash()`) for browser-only deferred events, or `->deferBrowser()->toServer()->dispatch()` to send server delivery immediately and flash browser delivery for the redirect using the exact same `eventId`.

## Output
- Session flash array under `config('mix-pixel.deferred.session_key')` containing serialized browser-only payloads (`customer: null`).
- `DeliveryResult` entries with status `DeliveryStatus::Deferred`, or `Skipped` (`errorCode: 'missing_session'`) / `MissingSessionException` when no session exists.

## Flow
1. Request A calls `defer()` or `deferBrowser()->dispatch()`.
2. `CoreDispatcher` calls `ConversionPayload::forDeferredBrowser()` to strip PII and hands the event to `SessionDeferredEventStore`.
3. `SessionDeferredEventStore` appends without overwriting, trims to `max_events`, and flashes to the session.
4. Request B runs the explicitly registered `mix-pixel.restore-deferred` (`RestoreDeferredConversions`) middleware, pulling and clearing the flash key once into the scoped `BrowserEventCollector`.
5. `<x-mix-pixel::scripts />` and `<x-mix-pixel::events />` render base scripts once and consume collected events once.

## Files
- `src/Laravel/Support/SessionDeferredEventStore.php` - Append-safe session flash storage.
- `src/Laravel/Middleware/RestoreDeferredConversions.php` - Explicit restore middleware (`mix-pixel.restore-deferred`).
- `src/Laravel/Support/BrowserScriptRenderer.php` - Base script deduplication and one-time event rendering.
- `src/Laravel/View/Components/Scripts.php` & `resources/views/components/scripts.blade.php` - `<x-mix-pixel::scripts />`.
- `src/Laravel/View/Components/Events.php` & `resources/views/components/events.blade.php` - `<x-mix-pixel::events />`.

## What it touches
- Request session via `$request->hasSession()` / `$request->session()`.
- Middleware is **not** globally registered, leaving stateless/API routes untouched.

## Tests
- `tests/Feature/DeferredEventsLifecycleTest.php` - Redirect lifecycle, ordering, no overwrite, one-time consumption, PII stripping, missing session policies, stateless middleware no-op.
- `tests/Feature/BladeComponentsTest.php` - Base script deduplication, XSS escaping, one-time rendering, global disable.

## Notes
- Session flash is a short-lived browser handoff across redirects, **not** durable server delivery.

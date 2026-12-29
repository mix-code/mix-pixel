# Queues, Retries, and Events

- **Version added:** v1.0.0
- **Status:** active

## Summary
Opt-in queued server-side delivery via `SendServerConversionJob`, bounded retry/backoff with transient vs permanent error classification, and Laravel lifecycle events (`ConversionDispatched`, `ServerDeliveryCompleted`, `ServerDeliveryFailed`).

## Input
- Config under `mix-pixel.queue`: `enabled` (default `false`), `connection`, `queue`, `tries` (`3`), `backoff` (`[10, 60, 300]`).
- Per-event overrides: `->queued()` and `->sync()`.

## Output
- Synchronous mode returns `DeliveryStatus::Delivered` / `Failed` / `Unsupported` / `InvalidConfiguration`.
- Queued mode dispatches `SendServerConversionJob` and returns `DeliveryStatus::Queued` — **never** `Delivered`.
- Emitted Laravel events:
  - `ConversionDispatched(DispatchReport $report)`
  - `ServerDeliveryCompleted(DeliveryResult $result)` (only on `Delivered`)
  - `ServerDeliveryFailed(DeliveryResult $result)` (only on failure or `Unsupported`)

## Flow
1. `LaravelServerDeliveryTransport` checks `$payload->queueOverride ?? $configuration->isQueueEnabled()`.
2. When queued, it serializes only `array $payloadData`, `string $driverValue`, `string $destinationName`, `int $tries`, and `list<int> $backoffSeconds` — never tokens, SDK objects, or services.
3. At execution time, `SendServerConversionJob::handle()` reconstructs `ConversionPayload`, resolves fresh `DestinationConfig` credentials, and calls `$driver->send()`.
4. On `Delivered`, `ServerDeliveryCompleted` is dispatched.
5. On transient `Failed` (HTTP 429/5xx, timeouts, TikTok transient codes), `ServerDeliveryFailed` is dispatched and `TransientDeliveryException` is thrown for bounded retry.
6. On permanent `Failed` (4xx except 429), `InvalidConfiguration`, or `Unsupported`, `ServerDeliveryFailed` is dispatched and `$this->fail(...)` stops retries immediately.

## Files
- `src/Core/Exceptions/TransientDeliveryException.php` - Retry signal exception carrying `DeliveryResult`.
- `src/Laravel/Jobs/SendServerConversionJob.php` - Serializable `ShouldQueue` job.
- `src/Laravel/Support/LaravelServerDeliveryTransport.php` - Sync/queued transport.
- `src/Laravel/Support/ConfigRepositoryAdapter.php` - Exposes `queueConfig()`.
- `src/Laravel/Events/ConversionDispatched.php` - Dispatched after each `CoreDispatcher` run.
- `src/Laravel/Events/ServerDeliveryCompleted.php` - Dispatched on accepted server delivery.
- `src/Laravel/Events/ServerDeliveryFailed.php` - Dispatched on server delivery failure or unsupported outcome.
- `src/MixPixelServiceProvider.php` - Wires queue transport and event callbacks.

## What it touches
- `Illuminate\Contracts\Bus\Dispatcher` and `Illuminate\Contracts\Events\Dispatcher`.

## Tests
- `tests/Feature/QueuedServerDeliveryTest.php` - Sync default, global queue, per-event overrides, secret-free serialization, Event ID stability, transient retry exception, permanent `fail()`, and Laravel events.

## Notes
- If the resolved Laravel queue connection uses the `sync` driver (e.g., `QUEUE_CONNECTION=sync`), `LaravelServerDeliveryTransport` executes `$driver->send()` directly instead of dispatching `SendServerConversionJob`, preventing uncaught `TransientDeliveryException` errors in web requests and returning the real `Delivered`/`Failed` status.
- Persistent database outbox / delivery history is excluded from v1.0.0 and reserved for a separate approved proposal.

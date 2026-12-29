---
name: mix-pixel-testing
description: "Use when writing, updating, or debugging Pest or PHPUnit tests for Laravel code that uses mix-code/mix-pixel, including MixPixel::fake(), FakeConversionTracker assertions, faking Meta Conversions API or TikTok Events API HTTP requests, testing deferred session redirect flows, testing SendServerConversionJob queues, or verifying PII and XSS safety."
license: MIT
metadata:
  author: mix-code
---
@php
/** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
# Testing MixPixel

Never make live HTTP calls to Meta or TikTok in automated tests. Use `MixPixel::fake()` for application tests and `Http::fake()` / `Queue::fake()` / `Event::fake()` for integration tests.

## `MixPixel::fake()` Assertions

`MixPixel::fake()` swaps the Facade and `ConversionTracker` binding with `MixCode\MixPixel\Testing\FakeConversionTracker`.

| Method | Purpose |
| --- | --- |
| `assertTracked(ConversionEvent\|CustomEvent $event, ?Closure $callback = null)` | Assert event was tracked (optional `ConversionPayload` predicate). |
| `assertNotTracked(ConversionEvent\|CustomEvent $event, ?Closure $callback = null)` | Assert event was not tracked. |
| `assertNothingTracked()` | Assert zero events were tracked. |
| `assertTrackedCount(int $expected)` | Assert exact count of recorded calls. |
| `assertDeferred(ConversionEvent\|CustomEvent $event, ?Closure $callback = null)` | Assert event used `defer()`/`flash()` or `deferBrowser()`. |
| `assertSentToDriver(Driver $driver, ConversionEvent\|CustomEvent\|null $event = null)` | Assert target driver selection. |
| `assertEventId(string $eventId)` | Assert exact deduplication `eventId`. |
| `recorded()` | Inspect `list<RecordedConversion>`. |

## Complete Test Example

@boostsnippet("Fake Tracker, Provider HTTP, and Queue Testing", "php")
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Facades\MixPixel;
use MixCode\MixPixel\Laravel\Jobs\SendServerConversionJob;

// 1. Unit / controller test with MixPixel::fake()
$fake = MixPixel::fake();
// ... run code under test ...
$fake->assertTracked(ConversionEvent::Purchase, fn (ConversionPayload $p): bool => $p->value === 1200.0)
    ->assertSentToDriver(Driver::Facebook, ConversionEvent::Purchase)
    ->assertEventId('ord-1001');

// 2. Integration test with Http::fake() (TikTok requires JSON code === 0)
Http::fake([
    'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
    'https://business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'], 200),
]);

// 3. Queue test (returns Queued, never Delivered)
Queue::fake();
$report = MixPixel::track(ConversionEvent::Lead)->for(Driver::Facebook)->queued()->toServer()->dispatch();
expect($report->all()[0]->status)->toBe(DeliveryStatus::Queued);
Queue::assertPushed(SendServerConversionJob::class, function (SendServerConversionJob $job): bool {
    return ! str_contains(serialize($job), 'your-secret-token');
});
Http::assertSent(fn (Request $r): bool => $r->hasHeader('Authorization'));
@endboostsnippet

## Deferred Redirect & Security Checks

- Test redirects through `followingRedirects()` against a route using `mix-pixel.restore-deferred`, assert both driver payloads share `eventId`, and send a second `GET` verifying events are not re-emitted.
- Assert raw emails, phones, and `access_token` values never appear in session flash (`session('mix_pixel.deferred_events')`), `toDiagnosticArray()`, serialized `SendServerConversionJob`, `{{ $assist->artisanCommand('mix-pixel:diagnose') }}` output, or rendered HTML.
- Assert untrusted strings (e.g., `</script><script>alert(1)</script>`) are escaped (`\u003C\/script\u003E`) in rendered `<x-mix-pixel::events />` output.

## Common Mistakes

- Faking TikTok HTTP 200 with an empty body or omitting `'code' => 0` — TikTok treats missing/non-zero `code` as `DeliveryStatus::Failed`.
- Asserting `ServerDeliveryCompleted` fired after `->queued()` — queued calls return `Queued` and emit `ServerDeliveryCompleted` only when `SendServerConversionJob::handle()` succeeds.
- Using live Meta/TikTok credentials in automated suites.

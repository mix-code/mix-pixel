---
name: mix-pixel-development
description: "Use when installing, configuring, or implementing conversion tracking with mix-code/mix-pixel in a Laravel application, including MixPixel::track(), Facebook Pixel, Meta Conversions API, TikTok Pixel, TikTok Events API v1.3, Blade pixel components, deferred redirect tracking, queued server delivery, Meta/TikTok Test Events, identity hashing, or custom drivers."
license: MIT
metadata:
  author: mix-code
---
@php
/** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
# MixPixel Development

Track conversions through `MixCode\MixPixel\Facades\MixPixel` (or injected `MixCode\MixPixel\Core\Contracts\ConversionTracker`). Keep Core provider-independent and preserve the same `eventId` across browser, server, deferred, and queued deliveries.

## Setup Commands

- Publish config: `{{ $assist->artisanCommand('vendor:publish --tag="mix-pixel-config"') }}`
- Publish views (optional): `{{ $assist->artisanCommand('vendor:publish --tag="mix-pixel-views"') }}`
- Inspect driver/destination readiness (secret-free): `{{ $assist->artisanCommand('mix-pixel:diagnose') }}`

Config values in `config/mix-pixel.php` stay backed strings (`config:cache`-safe).

## Quick Reference

| Task | API |
| --- | --- |
| Standard event | `MixPixel::track(ConversionEvent::Purchase, value: 1200.0, currency: 'EGP')` |
| Custom event | `MixPixel::track(CustomEvent::make('BookDemo'))` |
| Override drivers (this call only) | `->drivers([Driver::Facebook])` or `->for(Driver::TikTok)` |
| Override destination | `->destination(Driver::Facebook, 'staging')` or `->destinations([...])` |
| Delivery channels | `->toBrowser()`, `->toServer()`, `->toBoth()`, `->via([...])` |
| Browser-only deferred | `->defer()` (alias `->flash()`) |
| Immediate server + deferred browser | `->deferBrowser()->toServer()->dispatch()` |
| Queue override | `->queued()` or `->sync()` |
| Custom driver extension | Implement `DriverContract` + `BrowserDriver`/`ServerDriver`, then `MixPixel::registerDriver($driver)` |
| Blade layout components | `<x-mix-pixel::scripts />` in `<head>` and `<x-mix-pixel::events />` in `<body>` |
| Opt out of auto `PageView` | `MixPixel::withoutAutoPageView()`, `MIX_PIXEL_AUTO_PAGE_VIEW=false`, or `drivers.*.auto_page_view = false` |
| Restore middleware (explicit, `web` only) | `Route::middleware(['web', 'mix-pixel.restore-deferred'])` |

For full Meta/TikTok event and source mappings, hashing rules, Test Events validation, queue retry behavior, and lifecycle events, read [`references/providers-and-mapping.md`](references/providers-and-mapping.md).

## Checkout Redirect Pattern

@boostsnippet("Immediate Server CAPI + Deferred Browser Pixel", "php")
use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Facades\MixPixel;

$report = MixPixel::track(ConversionEvent::Purchase, value: 1200.00, currency: 'EGP')
    ->eventId((string) $order->tracking_id)
    ->source(EventSource::Website)
    ->sourceUrl(url()->current())
    ->contents([new ContentItem(id: 'SKU-1', quantity: 1, price: 1200.00)])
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
    ->deferBrowser()
    ->toServer()
    ->dispatch();

return redirect()->route('orders.thank-you');
@endboostsnippet

## Guardrails

- `ConversionBuilder` is immutable; capture the returned instance when chaining.
- Never pass `[]` to `->drivers([])` or `->via([])` (throws `InvalidDriverSelectionException`).
- Never register `mix-pixel.restore-deferred` globally; stateless routes stay untouched.
- Treat session flash as a short-lived browser redirect handoff, never durable server delivery. Customer PII is stripped automatically before flashing.
- Keep `test_events.enabled` strictly `false` in production; enabling without `event_code` returns `DeliveryStatus::InvalidConfiguration` without calling HTTP.
- Never treat `DeliveryStatus::Queued`, `Collected`, or `Deferred` as `Delivered`.

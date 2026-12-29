@php
/** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
# MixPixel

- `mix-code/mix-pixel` is a stateless, zero-migration conversion tracking package with a provider-independent Core and internal Facebook (Meta) and TikTok drivers.
- Always use typed enums (`Driver`, `ConversionEvent`, `EventSource`, `DeliveryMethod`) or `CustomEvent::make()` — never pass raw strings to `MixPixel::track()`, `drivers()`, or `via()`.
- Per-operation overrides (`drivers()`, `for()`, `destination()`, `destinations()`, `via()`) are immutable and never mutate `config('mix-pixel')`. Passing `[]` to `drivers([])` or `via([])` throws `InvalidDriverSelectionException`.
- Keep `EventSource` and `DeliveryMethod` independent (e.g., an `EventSource::App` or `EventSource::Email` event can be sent via `->toServer()`).
- Distinguish `DeliveryStatus` outcomes: `Queued`, `Collected`, and `Deferred` are **not** `Delivered`; TikTok server delivery requires HTTP 2xx **and** JSON `code === 0`, and returns `Unsupported` for `EventSource::Other`.
- Never enable `test_events` in production, and never log, serialize into jobs, or store in session flash raw customer PII or access tokens.
- Never register the `mix-pixel.restore-deferred` middleware globally; apply it only to stateful `web` routes rendering `<x-mix-pixel::scripts />` and `<x-mix-pixel::events />`.
- Auto `PageView` is enabled by default with a shared `event_id` across Browser and Server (emitted via `<x-mix-pixel::events />`, never bare base-script calls). Opt out globally (`MIX_PIXEL_AUTO_PAGE_VIEW=false`), per driver (`drivers.*.auto_page_view`), or per request (`MixPixel::withoutAutoPageView()`).
- When a Laravel user is authenticated, `email` (`em`/`email`) and `external_id` are automatically filled and SHA-256 hashed unless `mix-pixel.identity.auto_resolve_authenticated_user` is `false`. Request context (`clientIpAddress`, `clientUserAgent`, `_fbp`, `_fbc`, `_ttp`, `ttclid`) is automatically fetched from the current request unless `mix-pixel.identity.auto_resolve_request_context` is `false`; explicit `CustomerData` values always take precedence.
- Use `{{ $assist->artisanCommand('vendor:publish --tag="mix-pixel-config"') }}` to publish config and `{{ $assist->artisanCommand('mix-pixel:diagnose') }}` to inspect readiness without leaking secrets.
- Activate `mix-pixel-development` when configuring, implementing, or extending MixPixel tracking, and `mix-pixel-testing` when writing or debugging tests involving MixPixel.

@boostsnippet("Track a Conversion", "php")
use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Facades\MixPixel;

$report = MixPixel::track(ConversionEvent::Purchase, value: 1200.00, currency: 'EGP')
    ->eventId((string) $order->tracking_id)
    ->source(EventSource::Website)
    ->contents([new ContentItem(id: 'SKU-1', quantity: 1, price: 1200.00)])
    ->customer(new CustomerData(email: $order->email, phone: $order->phone))
    ->toBrowser()
    ->toServer()
    ->dispatch();
@endboostsnippet

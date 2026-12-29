# TikTok Driver (TikTok Pixel & Events API v1.3)

- **Version added:** v1.0.0
- **Status:** active

## Summary
Internal TikTok driver supporting TikTok Pixel browser events (`ttq`) and TikTok Events API v1.3 server events (`POST /open_api/v1.3/event/track/`) using Laravel's HTTP Client with zero external TikTok SDK dependency.

## Input
- Config under `mix-pixel.drivers.tiktok`:
  - `enabled` (`bool`)
  - `api_version` (default `'v1.3'`)
  - `base_url` (default `'https://business-api.tiktok.com/open_api'`)
  - `auto_page_view` (`bool`, default `true` — controls unified deduplicated `PageView`, not bare base-script calls)
  - `default_destination` (`string`)
  - `destinations.{name}.{pixel_id, access_token, test_events.{enabled, event_code}}`

## Output
- Browser: Guarded TikTok Pixel base snippet with `ttq.load(pixelId)` and `ttq.instance(pixelId).track(eventName, properties, {event_id})` encoded via `SafeJsonEncoder`.
- Server: `POST` with `Access-Token` header, `event_source`, `event_source_id`, `data`, optional `page` (`url`, `referrer`), hashed `user` (`email`, `phone`, `external_id`), plaintext `ip`/`user_agent`/`ttp`/`ttclid`, `properties`, and optional root `test_event_code`.

## Flow
1. `MixPixelServiceProvider` registers `TikTokDriver` in `DriverRegistry`.
2. Server delivery checks credentials, Test Events config, and `TikTokEventSourceMapper` (`EventSource::Other` returns `DeliveryStatus::Unsupported` without calling HTTP).
3. Response counts as `DeliveryStatus::Delivered` **only** when HTTP status is 2xx **and** JSON `code === 0`.

## Files
- `src/Drivers/TikTok/TikTokDriver.php` - Implements `BrowserDriver` and `ServerDriver`.
- `src/Drivers/TikTok/Mapping/TikTokEventMapper.php` - Maps events (`Lead -> SubmitForm`, `Purchase -> CompletePayment`, etc.).
- `src/Drivers/TikTok/Mapping/TikTokEventSourceMapper.php` - Maps `EventSource` to `web`, `app`, `offline`, `crm`, or `null` for `Other`.
- `src/Drivers/TikTok/Mapping/TikTokUserDataMapper.php` - Hashes PII as lowercase SHA-256 hex strings; leaves `ip`, `user_agent`, `ttp`, `ttclid` plaintext.
- `src/Drivers/TikTok/Mapping/TikTokPropertiesMapper.php` - Maps `properties` and `contents`.
- `src/Drivers/TikTok/Browser/TikTokBrowserRenderer.php` - Renders TikTok Pixel base and event scripts.
- `src/Drivers/TikTok/Server/TikTokEventsApiClient.php` - Sends Events API v1.3 requests via Laravel HTTP Client.

## What it touches
- `Illuminate\Http\Client\Factory` (`Http::fake()` compatible).
- `IdentityHasher` and `SafeJsonEncoder` from Core.

## Tests
- `tests/Unit/Drivers/TikTok/TikTokMappingTest.php` - Event, source, user hashing, and properties mappings.
- `tests/Unit/Drivers/TikTok/TikTokBrowserRendererTest.php` - Base snippet loader guard, `event_id`, and XSS escaping.
- `tests/Feature/Drivers/TikTokServerDeliveryTest.php` - v1.3 payload, `Access-Token`, `EventSource::Other`, `code === 0`, error classification, token redaction, Test Events isolation, and timeouts.

## Notes
- TikTok Events API does not accept `EventSource::Other`; the driver reports `DeliveryStatus::Unsupported` (`errorCode: 'unsupported_event_source'`) explicitly instead of guessing a source.

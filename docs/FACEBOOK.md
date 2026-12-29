# Facebook Driver (Meta Pixel & Conversions API)

- **Version added:** v1.0.0
- **Status:** active

## Summary
Internal Facebook driver supporting Meta Pixel browser events (`fbevents.js`) and Meta Conversions API server events (`POST /{api_version}/{pixel_id}/events`) using Laravel's HTTP Client with zero external Meta SDK dependency.

## Input
- Config under `mix-pixel.drivers.facebook`:
  - `enabled` (`bool`)
  - `api_version` (default `'v23.0'`)
  - `base_url` (default `'https://graph.facebook.com'`)
  - `auto_page_view` (`bool`, default `true` — controls unified deduplicated `PageView`, not bare base-script calls)
  - `default_destination` (`string`)
  - `destinations.{name}.{pixel_id, access_token, test_events.{enabled, event_code}}`

## Output
- Browser: Meta `fbevents.js` snippet with `fbq('init', pixelId)`, plus `fbq('track'|'trackCustom'|'trackSingle'|'trackSingleCustom', ..., {eventID})` encoded via `SafeJsonEncoder`.
- Server: `POST` to Meta Graph API with `Authorization: Bearer {access_token}`, mapped `event_name`, Unix `event_time`, `event_id`, `action_source`, hashed `user_data`, `custom_data`, and optional root `test_event_code`.

## Flow
1. `MixPixelServiceProvider` registers `FacebookDriver` in `DriverRegistry`.
2. Browser delivery renders base script once per pixel ID and safely escaped event calls sharing `eventID`.
3. Server delivery validates credentials and Test Events config, maps payload via Facebook mappers, sends HTTP `POST` with Bearer auth, and returns a structured `DeliveryResult`.

## Files
- `src/Drivers/Facebook/FacebookDriver.php` - Implements `BrowserDriver` and `ServerDriver`.
- `src/Drivers/Facebook/Mapping/FacebookEventMapper.php` - Maps `ConversionEvent` / `CustomEvent` to Meta event names.
- `src/Drivers/Facebook/Mapping/FacebookActionSourceMapper.php` - Maps all 9 `EventSource` cases to `action_source`.
- `src/Drivers/Facebook/Mapping/FacebookUserDataMapper.php` - Hashes PII as single-element lowercase SHA-256 arrays; leaves `client_ip_address`, `client_user_agent`, `fbc`, `fbp` plaintext.
- `src/Drivers/Facebook/Mapping/FacebookCustomDataMapper.php` - Maps `custom_data` including `contents` and `num_items`.
- `src/Drivers/Facebook/Browser/FacebookBrowserRenderer.php` - Renders Meta Pixel base and event scripts.
- `src/Drivers/Facebook/Server/FacebookConversionsApiClient.php` - Sends Conversions API requests via Laravel HTTP Client.

## What it touches
- `Illuminate\Http\Client\Factory` (`Http::fake()` compatible).
- `IdentityHasher` and `SafeJsonEncoder` from Core.

## Tests
- `tests/Unit/Drivers/Facebook/FacebookMappingTest.php` - Event, action source, user data hashing, and custom data mappings.
- `tests/Unit/Drivers/Facebook/FacebookBrowserRendererTest.php` - Single/multi-pixel rendering, `eventID`, and XSS escaping.
- `tests/Feature/Drivers/FacebookServerDeliveryTest.php` - HTTP payload, Bearer header, Test Events isolation/validation, error classification, token redaction, and timeouts.

## Notes
- **Testing in Meta Events Manager:** Copy your Test Event Code from Events Manager → Test Events into `MIX_PIXEL_FACEBOOK_TEST_EVENT_CODE` and set `MIX_PIXEL_FACEBOOK_TEST_EVENTS_ENABLED=true`.
- **Before production:** Always set `MIX_PIXEL_FACEBOOK_TEST_EVENTS_ENABLED=false`. Test Events is strictly opt-in and never enabled automatically based on `APP_ENV`.
- Server `test_event_code` does **not** configure browser Pixel debug mode; browser events share `eventID` for deduplication with Conversions API.

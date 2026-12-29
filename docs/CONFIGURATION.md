# Configuration

- **Version added:** v1.0.0
- **Status:** active

## Summary
Centralized configuration for `mix-code/mix-pixel`, published to `config/mix-pixel.php` with tag `mix-pixel-config`. All defaults use backed string values so `php artisan config:cache` is completely safe.

## Input
- `enabled` (`bool`, env `MIX_PIXEL_ENABLED`, default `true`)
- `defaults.drivers` (`list<string>`, default `['facebook', 'tiktok']`)
- `defaults.delivery` (`list<string>`, default `['browser', 'server']`)
- `defaults.source` (`string`, default `'website'`)
- `defaults.currency` (`?string`, env `MIX_PIXEL_DEFAULT_CURRENCY`, default `'USD'`)
- `auto_page_view.enabled` (`bool`, env `MIX_PIXEL_AUTO_PAGE_VIEW`, default `true`)
- `auto_page_view.delivery` (`list<string>`, default `['browser', 'server']`)
- `identity.auto_resolve_authenticated_user` (`bool`, env `MIX_PIXEL_AUTO_IDENTIFY_USER`, default `true`)
- `identity.auto_resolve_request_context` (`bool`, env `MIX_PIXEL_AUTO_REQUEST_CONTEXT`, default `true`)
- `identity.guard` (`?string`, env `MIX_PIXEL_AUTH_GUARD`, default `null`)
- `identity.email_attribute` (`string`, default `'email'`)
- `deferred.session_key` (`string`, default `'mix_pixel.deferred_events'`)
- `deferred.max_events` (`int`, default `50`)
- `deferred.missing_session` (`'skip'|'throw'`, env `MIX_PIXEL_MISSING_SESSION`, default `'skip'`)
- `queue.enabled` (`bool`, env `MIX_PIXEL_QUEUE_ENABLED`, default `false`)
- `queue.connection` (`?string`), `queue.queue` (`string`), `queue.tries` (`int`, `3`), `queue.backoff` (`list<int>`, `[10, 60, 300]`)
- `http.timeout` (`int`, `10`), `http.connect_timeout` (`int`, `5`)
- `drivers.{driver}` (`enabled`, `api_version`, `base_url`, `auto_page_view`, `default_destination`, `destinations.{name}.{pixel_id, access_token, test_events.{enabled, event_code}}`)

## Output
- Resolved at the Laravel boundary by `ConfigRepositoryAdapter`, `DefaultsResolver`, and `DestinationResolver`.
- `php artisan mix-pixel:diagnose` reports readiness without printing secrets or Test Event codes.

## Flow
1. Publish config: `php artisan vendor:publish --tag="mix-pixel-config"`.
2. `ConfigRepositoryAdapter` wraps `Illuminate\Contracts\Config\Repository`.
3. `DefaultsResolver` converts raw config values into typed `ResolvedDefaults`.
4. `DestinationResolver` produces per-driver `DestinationConfig` instances.

## Files
- `config/mix-pixel.php` - Package configuration file.
- `src/Laravel/Support/ConfigRepositoryAdapter.php` - `ConfigurationSource` implementation.
- `src/Commands/DiagnoseCommand.php` - `mix-pixel:diagnose` diagnostic command.

## What it touches
- Laravel config repository and environment variables during config loading.

## Tests
- `tests/Feature/ServiceProviderBootstrapTest.php` - Config merge and publish tag checks.
- `tests/Feature/LaravelIntegrationTest.php` - `mix-pixel:diagnose` output and secret redaction.

## Notes
- Per-operation overrides (`->drivers([...])`, `->for(...)`, `->destination(...)`) never mutate config.

# Laravel Boost Integration

- **Version added:** v1.1.0
- **Status:** active

## Summary
Ships built-in Laravel Boost third-party package guidelines and agent skills under `resources/boost/` so AI coding agents automatically understand `mix-code/mix-pixel` conventions, provider mappings, deferred redirect flows, queues, and testing patterns when a host app runs `php artisan boost:install` or `php artisan boost:update`.

## Input
- Host Laravel application requiring `mix-code/mix-pixel` directly and running `php artisan boost:install` or `php artisan boost:update`.
- Laravel Boost (`laravel/boost` v2+) scans `resources/boost/guidelines` and `resources/boost/skills` via `PackageRegistry::boostPath()` and `ThirdPartyPackage::discover()`.

## Output
- Guidelines rendered from `resources/boost/guidelines/core.blade.php` using `RendersBladeGuidelines` (`$assist` and `@boostsnippet`).
- Two discoverable skills rendered from `.blade.php` to `.md` (plus `references/` copied verbatim by `SkillWriter`):
  - `mix-pixel-development`
  - `mix-pixel-testing`

## Flow
1. User installs `mix-code/mix-pixel` and runs `php artisan boost:install` or `php artisan boost:update`.
2. Boost discovers `resources/boost/guidelines` and `resources/boost/skills` (included in Composer archives because `.gitattributes` does not `export-ignore` `/resources`).
3. `GuidelineComposer` renders `core.blade.php` into the project's AI instructions.
4. `SkillComposer` parses YAML frontmatter (`name`, `description`) and `SkillWriter` writes rendered `SKILL.md` files plus `references/providers-and-mapping.md`.

## Files
- `resources/boost/guidelines/core.blade.php` - Concise always-on MixPixel guardrails, Artisan commands, skill cues, and canonical tracking snippet.
- `resources/boost/skills/mix-pixel-development/SKILL.blade.php` - On-demand skill for configuring, tracking, deferred redirects, queues, and custom drivers.
- `resources/boost/skills/mix-pixel-development/references/providers-and-mapping.md` - Complete Meta/TikTok mappings, hashing rules, HTTP contracts, Test Events, and queue/event reference.
- `resources/boost/skills/mix-pixel-testing/SKILL.blade.php` - On-demand skill for `MixPixel::fake()`, `Http::fake()`, `Queue::fake()`, redirect lifecycle, and privacy/XSS testing.

## What it touches
- Read automatically by `laravel/boost` (`PackageRegistry`, `ThirdPartyPackage`, `GuidelineComposer`, `SkillComposer`, `SkillWriter`).
- Zero runtime impact on Laravel applications without Boost.

## Tests
- `tests/Feature/BoostIntegrationTest.php` - Verifies guideline rendering, skill frontmatter discovery, reference file existence, zero unrendered Blade artifacts, valid FQCN references against `src/`, and `.gitattributes` distribution safety.

## Notes
- Every `MixCode\MixPixel\...` FQCN referenced inside `resources/boost/` is verified automatically by `BoostIntegrationTest`.

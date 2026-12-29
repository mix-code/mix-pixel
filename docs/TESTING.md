# Testing

- **Version added:** v1.0.0
- **Status:** active

## Summary
Documents how to test host applications using `FakeConversionTracker` (`MixPixel::fake()` in Stage 4) and how the package itself is verified with Pest, Larastan, and Pint.

## Input
- Host tests replace the tracker with `FakeConversionTracker` to assert events without hitting external APIs.
- Package tests use `Http::fake()`, `Queue::fake()`, `Event::fake()`, and stub driver contracts.

## Output
- Assertion methods on `FakeConversionTracker`: `assertTracked()`, `assertNotTracked()`, `assertNothingTracked()`, `assertTrackedCount()`, `assertDeferred()`, `assertSentToDriver()`, `assertEventId()`, and `recorded()`.

## Flow
1. Test installs `FakeConversionTracker`.
2. Application executes `track(...)->dispatch()` or `->defer()`.
3. Assertions inspect `RecordedConversion` entries (immutable `ConversionPayload`, `DispatchReport`, and `deferred` flag).

## Files
- `src/Testing/FakeConversionTracker.php` - In-memory `ConversionTracker` fake with PHPUnit/Pest assertions.
- `src/Testing/RecordedConversion.php` - Value object storing a recorded payload, report, and deferred state.

## What it touches
- Zero live HTTP requests; zero credentials required.

## Tests
- `tests/Unit/Testing/FakeConversionTrackerTest.php` - Covers recording, status distinctions, and assertion helpers.

## Notes
- Automated tests must never make live requests to Meta or TikTok APIs.

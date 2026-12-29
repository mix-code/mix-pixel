# Drivers

- **Version added:** v1.0.0
- **Status:** active

## Summary
Documents how drivers plug into `mix-code/mix-pixel` through capability contracts without modifying Core.

## Input
- Custom or built-in driver classes implementing `DriverContract` plus `BrowserDriver` and/or `ServerDriver`.

## Output
- Registered inside `DriverRegistry` (`InMemoryDriverRegistry`) and executed by `CoreDispatcher` and `BrowserScriptRenderer`.

## Flow
1. Implement `DriverContract` and optional capability interfaces (`BrowserDriver`, `ServerDriver`).
2. Register via `MixPixel::registerDriver($driver)` or `DriverRegistry::register($driver)` in a service provider.
3. Core resolves driver capabilities dynamically and returns `DeliveryStatus::Unsupported` when an unimplemented channel is requested.

## Files
- `src/Core/Contracts/DriverContract.php` - Base contract.
- `src/Core/Contracts/BrowserDriver.php` - Browser rendering contract.
- `src/Core/Contracts/ServerDriver.php` - Server delivery contract.
- `src/Core/Delivery/InMemoryDriverRegistry.php` - Driver registry implementation.
- `src/MixPixel.php` - Exposes `registerDriver()` and `registry()`.

## What it touches
- `DriverRegistry` singleton inside the Laravel container.

## Tests
- `tests/Feature/LaravelIntegrationTest.php` - Verifies `MixPixel::registerDriver()` extension point.
- `tests/Unit/Core/CoreDispatcherTest.php` - Verifies capability checks and `Unsupported` outcomes.

## Notes
- Adding a future provider requires zero changes to Core dispatch logic; if a new `Driver` enum case is added, register its driver config under `config/mix-pixel.php`.

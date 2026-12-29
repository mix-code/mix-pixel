# Public API

- **Version added:** v1.0.0
- **Status:** active

## Summary
Documents the type-safe enums, value objects, immutable DTOs, exceptions, and Core contracts exposed by `mix-code/mix-pixel`. Finite choices are represented strictly by string-backed PHP enums or validated value objects rather than arbitrary strings.

## Input
- `ConversionEvent` or `CustomEvent::make(string $name)` for event identity.
- `EventSource` for where the conversion occurred (independent of delivery method).
- `Driver` for selecting advertising providers.
- `DeliveryMethod` for selecting Browser vs Server channels.
- `CustomerData` (accepting raw strings or pre-hashed `IdentityHash::sha256(...)`) and `ContentItem`.

## Output
- `DeliveryResult` with explicit `DeliveryStatus` (`Delivered`, `Collected`, `Deferred`, `Queued`, `Skipped`, `Failed`, `Unsupported`, `InvalidConfiguration`).
- `DispatchReport` aggregating all `DeliveryResult` entries for a tracking operation with safe diagnostic output.

## Flow
1. Caller builds domain inputs using `Driver`, `ConversionEvent`/`CustomEvent`, `EventSource`, `DeliveryMethod`, `ContentItem`, and `CustomerData`.
2. Core converts inputs into an immutable, serializable `ConversionPayload`.
3. Drivers implement capability contracts (`BrowserDriver`, `ServerDriver`) extending `DriverContract`.
4. Outcomes are returned as `DeliveryResult` entries inside a `DispatchReport`.

## Files
- `src/Core/Enums/Driver.php` - Supported advertising drivers (`Facebook`, `TikTok`).
- `src/Core/Enums/ConversionEvent.php` - Provider-independent standard event catalog.
- `src/Core/Enums/EventSource.php` - Event origin channels (`Website`, `App`, `Email`, `PhoneCall`, `Chat`, `PhysicalStore`, `SystemGenerated`, `BusinessMessaging`, `Other`).
- `src/Core/Enums/DeliveryMethod.php` - Independent delivery channels (`Browser`, `Server`).
- `src/Core/Enums/DeliveryStatus.php` - Structured outcome statuses with `isSuccessful()` / `isFailure()`.
- `src/Core/Exceptions/MixPixelException.php` - Base package exception.
- `src/Core/Exceptions/InvalidDriverSelectionException.php` - Empty or invalid driver/delivery override exception.
- `src/Core/Exceptions/InvalidEventNameException.php` - Invalid custom event name exception.
- `src/Core/Exceptions/InvalidIdentityHashException.php` - Invalid SHA-256 pre-hashed digest exception.
- `src/Core/Exceptions/InvalidConfigurationException.php` - Invalid config value exception.
- `src/Core/Exceptions/MissingSessionException.php` - Missing session exception when `missing_session` is `'throw'`.
- `src/Core/Data/CustomEvent.php` - Validated custom event name value object.
- `src/Core/Data/IdentityHash.php` - Validated lowercase 64-char SHA-256 hex digest wrapper.
- `src/Core/Data/ContentItem.php` - Serializable line-item DTO.
- `src/Core/Data/CustomerData.php` - Serializable customer identity DTO with `redactedSummary()`.
- `src/Core/Data/ConversionPayload.php` - Immutable serializable event DTO with `forDeferredBrowser()`.
- `src/Core/Data/DestinationConfig.php` - Resolved per-driver destination configuration DTO.
- `src/Core/Data/ResolvedDefaults.php` - Typed defaults DTO.
- `src/Core/Data/DeliveryResult.php` - Structured delivery outcome with `toDiagnosticArray()`.
- `src/Core/Data/DispatchReport.php` - Aggregated results for a tracking operation.
- `src/Core/Contracts/DriverContract.php` - Base driver identity and capability interface.
- `src/Core/Contracts/BrowserDriver.php` - Browser pixel script rendering capability contract.
- `src/Core/Contracts/ServerDriver.php` - Server-side HTTP delivery capability contract.
- `src/Core/Contracts/DriverRegistry.php` - Driver registry contract.
- `src/Core/Contracts/DeferredEventStore.php` - Deferred browser event handoff contract.
- `src/Core/Contracts/EventIdGenerator.php` - Event ID generator contract.
- `src/Core/Contracts/ServerDeliveryTransport.php` - Server delivery execution transport contract.
- `src/Core/Contracts/ConfigurationSource.php` - Typed configuration boundary contract.

## What it touches
- `config/mix-pixel.php` references `Driver`, `DeliveryMethod`, and `EventSource` backed string values.

## Tests
- `tests/Unit/Core/EnumsTest.php` - Backed enum values and `DeliveryStatus` classification.
- `tests/Unit/Core/ValueObjectsTest.php` - `CustomEvent`, `IdentityHash`, `ContentItem`, `CustomerData`, and `DestinationConfig`.
- `tests/Unit/Core/ConversionPayloadSerializationTest.php` - Full round-trip serialization and `forDeferredBrowser()` PII stripping.
- `tests/Unit/Core/DeliveryResultAndReportTest.php` - Result constructors, diagnostic output, and report filtering.
- `tests/ArchTest.php` - Enforces Core isolation from Drivers and Facades, and string-backed enums.

## Notes
- `ConversionTracker` contract is added in Stage 3 alongside `ConversionBuilder` so return types remain strictly typed without stubs.

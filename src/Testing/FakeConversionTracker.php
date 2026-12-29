<?php

namespace MixCode\MixPixel\Testing;

use Closure;
use MixCode\MixPixel\Core\Contracts\ConversionTracker;
use MixCode\MixPixel\Core\Contracts\CustomerDataResolver;
use MixCode\MixPixel\Core\Contracts\EventIdGenerator;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DispatchReport;
use MixCode\MixPixel\Core\Data\ResolvedDefaults;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Core\Support\UuidEventIdGenerator;
use MixCode\MixPixel\Core\Tracking\ConversionBuilder;
use PHPUnit\Framework\Assert;

final class FakeConversionTracker implements ConversionTracker
{
    /**
     * @var list<RecordedConversion>
     */
    private array $recordedConversions = [];

    private ResolvedDefaults $defaults;

    private EventIdGenerator $eventIdGenerator;

    public function __construct(
        ?ResolvedDefaults $defaults = null,
        ?EventIdGenerator $eventIdGenerator = null,
        private readonly ?CustomerDataResolver $customerResolver = null,
    ) {
        $this->defaults = $defaults ?? new ResolvedDefaults(
            drivers: [Driver::Facebook, Driver::TikTok],
            deliveryMethods: [DeliveryMethod::Browser, DeliveryMethod::Server],
            source: EventSource::Website,
            currency: 'USD',
        );
        $this->eventIdGenerator = $eventIdGenerator ?? new UuidEventIdGenerator;
    }

    public function track(
        ConversionEvent|CustomEvent $event,
        ?float $value = null,
        ?string $currency = null,
    ): ConversionBuilder {
        return new ConversionBuilder(
            event: $event,
            defaults: $this->defaults,
            generatedEventId: $this->eventIdGenerator->generate(),
            onDispatch: fn (ConversionPayload $payload): DispatchReport => $this->record($payload, false),
            onDefer: fn (ConversionPayload $payload): DispatchReport => $this->record($payload->withDeliveryMethods([DeliveryMethod::Browser]), true),
            value: $value,
            currency: $currency,
            customerResolver: $this->customerResolver,
        );
    }

    /**
     * @return list<RecordedConversion>
     */
    public function recorded(): array
    {
        return $this->recordedConversions;
    }

    /**
     * @param  (Closure(ConversionPayload): bool)|null  $callback
     */
    public function assertTracked(ConversionEvent|CustomEvent $event, ?Closure $callback = null): self
    {
        $target = self::eventName($event);
        $matches = array_filter(
            $this->recordedConversions,
            static function (RecordedConversion $record) use ($target, $callback): bool {
                if ($record->payload->eventName() !== $target) {
                    return false;
                }

                return $callback === null || $callback($record->payload);
            },
        );

        Assert::assertNotEmpty($matches, sprintf('Expected conversion event [%s] to be tracked.', $target));

        return $this;
    }

    /**
     * @param  (Closure(ConversionPayload): bool)|null  $callback
     */
    public function assertNotTracked(ConversionEvent|CustomEvent $event, ?Closure $callback = null): self
    {
        $target = self::eventName($event);
        $matches = array_filter(
            $this->recordedConversions,
            static function (RecordedConversion $record) use ($target, $callback): bool {
                if ($record->payload->eventName() !== $target) {
                    return false;
                }

                return $callback === null || $callback($record->payload);
            },
        );

        Assert::assertEmpty($matches, sprintf('Unexpected conversion event [%s] was tracked.', $target));

        return $this;
    }

    public function assertNothingTracked(): self
    {
        Assert::assertCount(0, $this->recordedConversions, 'Expected no conversion events to be tracked.');

        return $this;
    }

    public function assertTrackedCount(int $expected): self
    {
        Assert::assertCount($expected, $this->recordedConversions, sprintf('Expected %d tracked conversion events.', $expected));

        return $this;
    }

    /**
     * @param  (Closure(ConversionPayload): bool)|null  $callback
     */
    public function assertDeferred(ConversionEvent|CustomEvent $event, ?Closure $callback = null): self
    {
        $target = self::eventName($event);
        $matches = array_filter(
            $this->recordedConversions,
            static function (RecordedConversion $record) use ($target, $callback): bool {
                if (! ($record->deferred || $record->payload->deferBrowser)) {
                    return false;
                }

                if ($record->payload->eventName() !== $target) {
                    return false;
                }

                return $callback === null || $callback($record->payload);
            },
        );

        Assert::assertNotEmpty($matches, sprintf('Expected conversion event [%s] to be deferred.', $target));

        return $this;
    }

    public function assertSentToDriver(Driver $driver, ConversionEvent|CustomEvent|null $event = null): self
    {
        $target = $event !== null ? self::eventName($event) : null;
        $matches = array_filter(
            $this->recordedConversions,
            static function (RecordedConversion $record) use ($driver, $target): bool {
                if (! in_array($driver, $record->payload->drivers, true)) {
                    return false;
                }

                return $target === null || $record->payload->eventName() === $target;
            },
        );

        Assert::assertNotEmpty($matches, sprintf('Expected conversion event to be sent to driver [%s].', $driver->value));

        return $this;
    }

    public function assertEventId(string $eventId): self
    {
        $matches = array_filter(
            $this->recordedConversions,
            static fn (RecordedConversion $record): bool => $record->payload->eventId === $eventId,
        );

        Assert::assertNotEmpty($matches, sprintf('Expected a tracked conversion with event ID [%s].', $eventId));

        return $this;
    }

    private function record(ConversionPayload $payload, bool $deferred): DispatchReport
    {
        $results = [];

        foreach ($payload->drivers as $driver) {
            $destination = $payload->destinationFor($driver) ?? 'default';

            foreach ($payload->deliveryMethods as $method) {
                $results[] = match (true) {
                    $method === DeliveryMethod::Browser && ($deferred || $payload->deferBrowser) => DeliveryResult::deferred($driver, $destination, $payload->eventName(), $payload->eventId),
                    $method === DeliveryMethod::Browser => DeliveryResult::collected($driver, $destination, $payload->eventName(), $payload->eventId),
                    $payload->queueOverride === true => DeliveryResult::queued($driver, $destination, $payload->eventName(), $payload->eventId),
                    default => DeliveryResult::delivered($driver, $destination, $payload->eventName(), $payload->eventId),
                };
            }
        }

        $report = new DispatchReport($payload->eventId, $payload->eventName(), $results);
        $this->recordedConversions[] = new RecordedConversion($payload, $report, $deferred);

        return $report;
    }

    private static function eventName(ConversionEvent|CustomEvent $event): string
    {
        return $event instanceof ConversionEvent ? $event->value : $event->name;
    }
}

<?php

use MixCode\MixPixel\Core\Contracts\BrowserDriver;
use MixCode\MixPixel\Core\Contracts\ConfigurationSource;
use MixCode\MixPixel\Core\Contracts\DeferredEventStore;
use MixCode\MixPixel\Core\Contracts\ServerDeliveryTransport;
use MixCode\MixPixel\Core\Contracts\ServerDriver;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Delivery\BrowserEventCollector;
use MixCode\MixPixel\Core\Delivery\CoreDispatcher;
use MixCode\MixPixel\Core\Delivery\InMemoryDriverRegistry;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Core\Exceptions\MissingSessionException;
use MixCode\MixPixel\Core\Tracking\DestinationResolver;

function makeDispatcherConfig(bool $globalEnabled, array $drivers, string $missingSession = 'skip'): ConfigurationSource
{
    return new class($globalEnabled, $drivers, $missingSession) implements ConfigurationSource
    {
        public function __construct(
            private readonly bool $globalEnabled,
            private readonly array $drivers,
            private readonly string $missingSession,
        ) {}

        public function isEnabled(): bool
        {
            return $this->globalEnabled;
        }

        public function rawDefaults(): array
        {
            return [];
        }

        public function rawDriverConfig(Driver $driver): array
        {
            return $this->drivers[$driver->value] ?? [];
        }

        public function isQueueEnabled(): bool
        {
            return false;
        }

        public function missingSessionBehavior(): string
        {
            return $this->missingSession;
        }

        public function httpConfig(): array
        {
            return ['timeout' => 10, 'connect_timeout' => 5];
        }

        public function isAutoPageViewEnabled(): bool
        {
            return true;
        }

        public function autoPageViewDeliveryMethods(): array
        {
            return [DeliveryMethod::Browser, DeliveryMethod::Server];
        }
    };
}

function makeFakeDeferredStore(bool $available): DeferredEventStore
{
    return new class($available) implements DeferredEventStore
    {
        /** @var list<ConversionPayload> */
        public array $items = [];

        public function __construct(private readonly bool $available) {}

        public function push(ConversionPayload $payload): void
        {
            $this->items[] = $payload;
        }

        public function consumeAll(): array
        {
            $items = $this->items;
            $this->items = [];

            return $items;
        }

        public function peek(): array
        {
            return $this->items;
        }

        public function isAvailable(): bool
        {
            return $this->available;
        }
    };
}

function makeSyncTransport(): ServerDeliveryTransport
{
    return new class implements ServerDeliveryTransport
    {
        public function deliver(ServerDriver $driver, ConversionPayload $payload, DestinationConfig $destination): DeliveryResult
        {
            return $driver->send($payload, $destination);
        }
    };
}

describe('CoreDispatcher', function () {
    it('dispatches browser and server delivery preserving event id and stripping deferred PII', function () {
        $registry = new InMemoryDriverRegistry;
        $registry->register(new class implements BrowserDriver, ServerDriver
        {
            public function driver(): Driver
            {
                return Driver::Facebook;
            }

            public function capabilities(): array
            {
                return [DeliveryMethod::Browser, DeliveryMethod::Server];
            }

            public function renderBaseScript(DestinationConfig $destination): string
            {
                return '';
            }

            public function renderEventScript(ConversionPayload $payload, DestinationConfig $destination, bool $multiplePixels = false): string
            {
                return '';
            }

            public function send(ConversionPayload $payload, DestinationConfig $destination): DeliveryResult
            {
                return DeliveryResult::delivered($this->driver(), $destination->name, $payload->eventName(), $payload->eventId);
            }
        });

        $config = makeDispatcherConfig(true, [
            'facebook' => [
                'enabled' => true,
                'default_destination' => 'default',
                'destinations' => [
                    'default' => ['pixel_id' => '123', 'access_token' => 'secret'],
                ],
            ],
            'tiktok' => ['enabled' => false],
        ]);

        $collector = new BrowserEventCollector;
        $deferredStore = makeFakeDeferredStore(true);
        $dispatchedReports = 0;
        $serverResults = 0;

        $dispatcher = new CoreDispatcher(
            configuration: $config,
            registry: $registry,
            destinations: new DestinationResolver($config),
            browserCollector: $collector,
            deferredStore: $deferredStore,
            serverTransport: makeSyncTransport(),
            onDispatched: function () use (&$dispatchedReports): void {
                $dispatchedReports++;
            },
            onServerResult: function () use (&$serverResults): void {
                $serverResults++;
            },
        );

        $payload = new ConversionPayload(
            event: ConversionEvent::Purchase,
            eventId: 'evt-order-1',
            occurredAt: new DateTimeImmutable,
            source: EventSource::Website,
            customer: new CustomerData(email: 'buyer@example.com'),
            drivers: [Driver::Facebook, Driver::TikTok],
            deliveryMethods: [DeliveryMethod::Browser, DeliveryMethod::Server],
            deferBrowser: true,
        );

        $report = $dispatcher->dispatch($payload);

        expect($report->forDriver(Driver::Facebook)[0]->status)->toBe(DeliveryStatus::Deferred)
            ->and($report->forDriver(Driver::Facebook)[1]->status)->toBe(DeliveryStatus::Delivered)
            ->and($report->forDriver(Driver::TikTok)[0]->status)->toBe(DeliveryStatus::Skipped)
            ->and($report->forDriver(Driver::TikTok)[1]->status)->toBe(DeliveryStatus::Skipped)
            ->and($deferredStore->items)->toHaveCount(1)
            ->and($deferredStore->items[0]->eventId)->toBe('evt-order-1')
            ->and($deferredStore->items[0]->customer)->toBeNull()
            ->and($collector->isEmpty())->toBeTrue()
            ->and($dispatchedReports)->toBe(1)
            ->and($serverResults)->toBe(2);
    });

    it('reports unsupported capabilities, invalid test event config, and missing session policies', function () {
        $registry = new InMemoryDriverRegistry;
        $registry->register(new class implements ServerDriver
        {
            public function driver(): Driver
            {
                return Driver::Facebook;
            }

            public function capabilities(): array
            {
                return [DeliveryMethod::Server];
            }

            public function send(ConversionPayload $payload, DestinationConfig $destination): DeliveryResult
            {
                return DeliveryResult::delivered($this->driver(), $destination->name, $payload->eventName(), $payload->eventId);
            }
        });

        $configSkip = makeDispatcherConfig(true, [
            'facebook' => [
                'enabled' => true,
                'default_destination' => 'default',
                'destinations' => [
                    'default' => [
                        'pixel_id' => '123',
                        'access_token' => 'secret',
                        'test_events' => ['enabled' => true, 'event_code' => ''],
                    ],
                ],
            ],
        ]);

        $dispatcher = new CoreDispatcher(
            configuration: $configSkip,
            registry: $registry,
            destinations: new DestinationResolver($configSkip),
            browserCollector: new BrowserEventCollector,
            deferredStore: makeFakeDeferredStore(false),
            serverTransport: makeSyncTransport(),
        );

        $report = $dispatcher->dispatch(new ConversionPayload(
            event: ConversionEvent::Lead,
            eventId: 'evt-2',
            occurredAt: new DateTimeImmutable,
            source: EventSource::Website,
            drivers: [Driver::Facebook],
            deliveryMethods: [DeliveryMethod::Browser, DeliveryMethod::Server],
        ));

        expect($report->forMethod(DeliveryMethod::Browser)[0]->status)->toBe(DeliveryStatus::Unsupported)
            ->and($report->forMethod(DeliveryMethod::Server)[0]->status)->toBe(DeliveryStatus::InvalidConfiguration)
            ->and($report->forMethod(DeliveryMethod::Server)[0]->errorCode)->toBe('missing_test_event_code');

        $registryWithBrowser = new InMemoryDriverRegistry;
        $registryWithBrowser->register(new class implements BrowserDriver
        {
            public function driver(): Driver
            {
                return Driver::TikTok;
            }

            public function capabilities(): array
            {
                return [DeliveryMethod::Browser];
            }

            public function renderBaseScript(DestinationConfig $destination): string
            {
                return '';
            }

            public function renderEventScript(ConversionPayload $payload, DestinationConfig $destination, bool $multiplePixels = false): string
            {
                return '';
            }
        });

        $configThrow = makeDispatcherConfig(true, [
            'tiktok' => [
                'enabled' => true,
                'default_destination' => 'default',
                'destinations' => ['default' => ['pixel_id' => 'TT1']],
            ],
        ], missingSession: 'throw');

        $throwingDispatcher = new CoreDispatcher(
            configuration: $configThrow,
            registry: $registryWithBrowser,
            destinations: new DestinationResolver($configThrow),
            browserCollector: new BrowserEventCollector,
            deferredStore: makeFakeDeferredStore(false),
            serverTransport: makeSyncTransport(),
        );

        $deferPayload = new ConversionPayload(
            event: ConversionEvent::Purchase,
            eventId: 'evt-3',
            occurredAt: new DateTimeImmutable,
            source: EventSource::Website,
            drivers: [Driver::TikTok],
            deliveryMethods: [DeliveryMethod::Browser],
        );

        expect(fn () => $throwingDispatcher->defer($deferPayload))->toThrow(MissingSessionException::class);
    });

    it('skips everything when package is globally disabled', function () {
        $config = makeDispatcherConfig(false, []);
        $dispatcher = new CoreDispatcher(
            configuration: $config,
            registry: new InMemoryDriverRegistry,
            destinations: new DestinationResolver($config),
            browserCollector: new BrowserEventCollector,
            deferredStore: makeFakeDeferredStore(true),
            serverTransport: makeSyncTransport(),
        );

        $report = $dispatcher->dispatch(new ConversionPayload(
            event: ConversionEvent::PageView,
            eventId: 'evt-global-off',
            occurredAt: new DateTimeImmutable,
            source: EventSource::Website,
            drivers: [Driver::Facebook],
            deliveryMethods: [DeliveryMethod::Browser, DeliveryMethod::Server],
        ));

        expect($report->all())->toHaveCount(2)
            ->and($report->all()[0]->status)->toBe(DeliveryStatus::Skipped)
            ->and($report->all()[0]->errorCode)->toBe('globally_disabled')
            ->and($report->all()[1]->status)->toBe(DeliveryStatus::Skipped);
    });
});

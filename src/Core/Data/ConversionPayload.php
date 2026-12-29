<?php

namespace MixCode\MixPixel\Core\Data;

use DateTimeImmutable;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;

final readonly class ConversionPayload
{
    /**
     * @param  list<ContentItem>  $contents
     * @param  list<string>  $contentIds
     * @param  array<string, scalar|array<int|string, mixed>|null>  $customParameters
     * @param  list<Driver>  $drivers
     * @param  array<string, string>  $destinations  Map of Driver value => destination identifier
     * @param  list<DeliveryMethod>  $deliveryMethods
     */
    public function __construct(
        public ConversionEvent|CustomEvent $event,
        public string $eventId,
        public DateTimeImmutable $occurredAt,
        public EventSource $source,
        public ?float $value = null,
        public ?string $currency = null,
        public array $contents = [],
        public array $contentIds = [],
        public ?string $contentType = null,
        public ?string $contentName = null,
        public ?string $searchTerm = null,
        public ?string $orderId = null,
        public ?string $sourceUrl = null,
        public ?string $referrer = null,
        public ?CustomerData $customer = null,
        public array $customParameters = [],
        public array $drivers = [],
        public array $destinations = [],
        public array $deliveryMethods = [],
        public bool $deferBrowser = false,
        public ?bool $queueOverride = null,
    ) {}

    public function eventName(): string
    {
        return $this->event instanceof ConversionEvent
            ? $this->event->value
            : $this->event->name;
    }

    public function isCustomEvent(): bool
    {
        return $this->event instanceof CustomEvent;
    }

    public function destinationFor(Driver $driver): ?string
    {
        return $this->destinations[$driver->value] ?? null;
    }

    /**
     * Produces a minimal browser-only copy stripped of customer PII for deferred session flash storage.
     */
    public function forDeferredBrowser(): self
    {
        return new self(
            event: $this->event,
            eventId: $this->eventId,
            occurredAt: $this->occurredAt,
            source: $this->source,
            value: $this->value,
            currency: $this->currency,
            contents: $this->contents,
            contentIds: $this->contentIds,
            contentType: $this->contentType,
            contentName: $this->contentName,
            searchTerm: $this->searchTerm,
            orderId: $this->orderId,
            sourceUrl: $this->sourceUrl,
            referrer: $this->referrer,
            customer: null,
            customParameters: $this->customParameters,
            drivers: $this->drivers,
            destinations: $this->destinations,
            deliveryMethods: [DeliveryMethod::Browser],
            deferBrowser: false,
            queueOverride: null,
        );
    }

    /**
     * @param  list<Driver>  $drivers
     */
    public function withDrivers(array $drivers): self
    {
        return new self(
            event: $this->event,
            eventId: $this->eventId,
            occurredAt: $this->occurredAt,
            source: $this->source,
            value: $this->value,
            currency: $this->currency,
            contents: $this->contents,
            contentIds: $this->contentIds,
            contentType: $this->contentType,
            contentName: $this->contentName,
            searchTerm: $this->searchTerm,
            orderId: $this->orderId,
            sourceUrl: $this->sourceUrl,
            referrer: $this->referrer,
            customer: $this->customer,
            customParameters: $this->customParameters,
            drivers: $drivers,
            destinations: $this->destinations,
            deliveryMethods: $this->deliveryMethods,
            deferBrowser: $this->deferBrowser,
            queueOverride: $this->queueOverride,
        );
    }

    /**
     * @param  list<DeliveryMethod>  $deliveryMethods
     */
    public function withDeliveryMethods(array $deliveryMethods): self
    {
        return new self(
            event: $this->event,
            eventId: $this->eventId,
            occurredAt: $this->occurredAt,
            source: $this->source,
            value: $this->value,
            currency: $this->currency,
            contents: $this->contents,
            contentIds: $this->contentIds,
            contentType: $this->contentType,
            contentName: $this->contentName,
            searchTerm: $this->searchTerm,
            orderId: $this->orderId,
            sourceUrl: $this->sourceUrl,
            referrer: $this->referrer,
            customer: $this->customer,
            customParameters: $this->customParameters,
            drivers: $this->drivers,
            destinations: $this->destinations,
            deliveryMethods: $deliveryMethods,
            deferBrowser: $this->deferBrowser,
            queueOverride: $this->queueOverride,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'event_type' => $this->isCustomEvent() ? 'custom' : 'standard',
            'event' => $this->eventName(),
            'event_id' => $this->eventId,
            'occurred_at' => $this->occurredAt->format(DATE_ATOM),
            'source' => $this->source->value,
            'value' => $this->value,
            'currency' => $this->currency,
            'contents' => array_map(
                static fn (ContentItem $item): array => $item->toArray(),
                $this->contents,
            ),
            'content_ids' => $this->contentIds,
            'content_type' => $this->contentType,
            'content_name' => $this->contentName,
            'search_term' => $this->searchTerm,
            'order_id' => $this->orderId,
            'source_url' => $this->sourceUrl,
            'referrer' => $this->referrer,
            'customer' => $this->customer?->toArray(),
            'custom_parameters' => $this->customParameters,
            'drivers' => array_map(
                static fn (Driver $driver): string => $driver->value,
                $this->drivers,
            ),
            'destinations' => $this->destinations,
            'delivery_methods' => array_map(
                static fn (DeliveryMethod $method): string => $method->value,
                $this->deliveryMethods,
            ),
            'defer_browser' => $this->deferBrowser,
            'queue_override' => $this->queueOverride,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $event = ($data['event_type'] ?? 'standard') === 'custom'
            ? CustomEvent::make((string) $data['event'])
            : ConversionEvent::from((string) $data['event']);

        $contents = [];

        if (is_array($data['contents'] ?? null)) {
            foreach ($data['contents'] as $item) {
                if (is_array($item)) {
                    /** @var array{id: string, quantity?: int, price?: float|int|null, name?: string|null, category?: string|null, brand?: string|null, item_type?: string|null} $item */
                    $contents[] = ContentItem::fromArray($item);
                }
            }
        }

        $drivers = [];

        if (is_array($data['drivers'] ?? null)) {
            foreach ($data['drivers'] as $driver) {
                $drivers[] = Driver::from((string) $driver);
            }
        }

        $deliveryMethods = [];

        if (is_array($data['delivery_methods'] ?? null)) {
            foreach ($data['delivery_methods'] as $method) {
                $deliveryMethods[] = DeliveryMethod::from((string) $method);
            }
        }

        $destinations = [];

        if (is_array($data['destinations'] ?? null)) {
            foreach ($data['destinations'] as $driverKey => $destinationName) {
                $destinations[(string) $driverKey] = (string) $destinationName;
            }
        }

        $contentIds = [];

        if (is_array($data['content_ids'] ?? null)) {
            foreach ($data['content_ids'] as $contentId) {
                $contentIds[] = (string) $contentId;
            }
        }

        /** @var array<string, scalar|array<int|string, mixed>|null> $customParameters */
        $customParameters = is_array($data['custom_parameters'] ?? null)
            ? $data['custom_parameters']
            : [];

        $customer = is_array($data['customer'] ?? null)
            ? CustomerData::fromArray($data['customer'])
            : null;

        return new self(
            event: $event,
            eventId: (string) $data['event_id'],
            occurredAt: new DateTimeImmutable((string) $data['occurred_at']),
            source: EventSource::from((string) $data['source']),
            value: isset($data['value']) ? (float) $data['value'] : null,
            currency: isset($data['currency']) ? (string) $data['currency'] : null,
            contents: $contents,
            contentIds: $contentIds,
            contentType: isset($data['content_type']) ? (string) $data['content_type'] : null,
            contentName: isset($data['content_name']) ? (string) $data['content_name'] : null,
            searchTerm: isset($data['search_term']) ? (string) $data['search_term'] : null,
            orderId: isset($data['order_id']) ? (string) $data['order_id'] : null,
            sourceUrl: isset($data['source_url']) ? (string) $data['source_url'] : null,
            referrer: isset($data['referrer']) ? (string) $data['referrer'] : null,
            customer: $customer,
            customParameters: $customParameters,
            drivers: $drivers,
            destinations: $destinations,
            deliveryMethods: $deliveryMethods,
            deferBrowser: (bool) ($data['defer_browser'] ?? false),
            queueOverride: array_key_exists('queue_override', $data) && $data['queue_override'] !== null
                ? (bool) $data['queue_override']
                : null,
        );
    }
}

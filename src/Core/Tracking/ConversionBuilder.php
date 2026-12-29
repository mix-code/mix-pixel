<?php

namespace MixCode\MixPixel\Core\Tracking;

use Closure;
use DateTimeImmutable;
use MixCode\MixPixel\Core\Contracts\CustomerDataResolver;
use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Data\DispatchReport;
use MixCode\MixPixel\Core\Data\ResolvedDefaults;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Core\Exceptions\InvalidDriverSelectionException;

final class ConversionBuilder
{
    private string $eventIdValue;

    private DateTimeImmutable $occurredAtValue;

    private EventSource $sourceValue;

    private ?float $valueAmount;

    private ?string $currencyCode;

    /**
     * @var list<ContentItem>
     */
    private array $contentItems = [];

    /**
     * @var list<string>
     */
    private array $contentIdsList = [];

    private ?string $contentTypeValue = null;

    private ?string $contentNameValue = null;

    private ?string $searchTermValue = null;

    private ?string $orderIdValue = null;

    private ?string $sourceUrlValue = null;

    private ?string $referrerValue = null;

    private ?CustomerData $customerData = null;

    /**
     * @var array<string, scalar|array<int|string, mixed>|null>
     */
    private array $customParametersMap = [];

    /**
     * @var list<Driver>|null
     */
    private ?array $driversOverride = null;

    /**
     * @var array<string, string>
     */
    private array $destinationOverrides = [];

    /**
     * @var list<DeliveryMethod>
     */
    private array $deliveryMethodsSelection;

    private bool $explicitDeliverySelected = false;

    private bool $deferBrowserFlag = false;

    private ?bool $queueOverrideFlag = null;

    /**
     * @param  Closure(ConversionPayload): DispatchReport  $onDispatch
     * @param  Closure(ConversionPayload): DispatchReport  $onDefer
     */
    public function __construct(
        private readonly ConversionEvent|CustomEvent $event,
        private readonly ResolvedDefaults $defaults,
        private readonly string $generatedEventId,
        private readonly Closure $onDispatch,
        private readonly Closure $onDefer,
        ?float $value = null,
        ?string $currency = null,
        private readonly ?CustomerDataResolver $customerResolver = null,
    ) {
        $this->eventIdValue = $generatedEventId;
        $this->occurredAtValue = new DateTimeImmutable;
        $this->sourceValue = $defaults->source;
        $this->valueAmount = $value;
        $this->currencyCode = $currency !== null ? strtoupper(trim($currency)) : $defaults->currency;
        $this->deliveryMethodsSelection = $defaults->deliveryMethods;
    }

    public function eventId(string $eventId): self
    {
        $clone = clone $this;
        $trimmed = trim($eventId);
        $clone->eventIdValue = $trimmed === '' ? $this->generatedEventId : $trimmed;

        return $clone;
    }

    public function occurredAt(DateTimeImmutable $timestamp): self
    {
        $clone = clone $this;
        $clone->occurredAtValue = $timestamp;

        return $clone;
    }

    public function source(EventSource $source): self
    {
        $clone = clone $this;
        $clone->sourceValue = $source;

        return $clone;
    }

    public function sourceUrl(?string $url): self
    {
        $clone = clone $this;
        $clone->sourceUrlValue = $url !== null && trim($url) !== '' ? trim($url) : null;

        return $clone;
    }

    public function referrer(?string $referrer): self
    {
        $clone = clone $this;
        $clone->referrerValue = $referrer !== null && trim($referrer) !== '' ? trim($referrer) : null;

        return $clone;
    }

    public function value(?float $value): self
    {
        $clone = clone $this;
        $clone->valueAmount = $value;

        return $clone;
    }

    public function currency(?string $currency): self
    {
        $clone = clone $this;
        $clone->currencyCode = $currency !== null && trim($currency) !== '' ? strtoupper(trim($currency)) : null;

        return $clone;
    }

    /**
     * @param  list<ContentItem>  $contents
     */
    public function contents(array $contents): self
    {
        $clone = clone $this;
        $clone->contentItems = $contents;

        return $clone;
    }

    /**
     * @param  list<string>  $contentIds
     */
    public function contentIds(array $contentIds): self
    {
        $clone = clone $this;
        $clone->contentIdsList = array_map('strval', $contentIds);

        return $clone;
    }

    public function contentType(?string $contentType): self
    {
        $clone = clone $this;
        $clone->contentTypeValue = $contentType;

        return $clone;
    }

    public function contentName(?string $contentName): self
    {
        $clone = clone $this;
        $clone->contentNameValue = $contentName;

        return $clone;
    }

    public function searchTerm(?string $searchTerm): self
    {
        $clone = clone $this;
        $clone->searchTermValue = $searchTerm;

        return $clone;
    }

    public function orderId(?string $orderId): self
    {
        $clone = clone $this;
        $clone->orderIdValue = $orderId;

        return $clone;
    }

    public function customer(?CustomerData $customer): self
    {
        $clone = clone $this;
        $clone->customerData = $customer;

        return $clone;
    }

    /**
     * @param  array<string, scalar|array<int|string, mixed>|null>  $parameters
     */
    public function customParameters(array $parameters): self
    {
        $clone = clone $this;
        $clone->customParametersMap = $parameters;

        return $clone;
    }

    /**
     * Replaces configured default drivers for this tracking operation only.
     *
     * @param  list<Driver>  $drivers
     */
    public function drivers(array $drivers): self
    {
        if ($drivers === []) {
            throw new InvalidDriverSelectionException('Driver selection cannot be empty.');
        }

        $unique = [];

        foreach ($drivers as $driver) {
            self::assertDriver($driver);

            if (! in_array($driver, $unique, true)) {
                $unique[] = $driver;
            }
        }

        $clone = clone $this;
        $clone->driversOverride = $unique;

        return $clone;
    }

    /**
     * Shorthand for selecting a single driver, replacing configured defaults.
     */
    public function for(Driver $driver): self
    {
        return $this->drivers([$driver]);
    }

    public function destination(Driver $driver, string $destination): self
    {
        $clone = clone $this;
        $clone->destinationOverrides[$driver->value] = trim($destination);

        return $clone;
    }

    /**
     * @param  array<string, string>  $destinations  Map of Driver value => destination name
     */
    public function destinations(array $destinations): self
    {
        $clone = clone $this;

        foreach ($destinations as $driverKey => $destinationName) {
            $clone->destinationOverrides[(string) $driverKey] = trim($destinationName);
        }

        return $clone;
    }

    /**
     * Replaces delivery methods for this tracking operation only.
     *
     * @param  list<DeliveryMethod>  $methods
     */
    public function via(array $methods): self
    {
        if ($methods === []) {
            throw new InvalidDriverSelectionException('Delivery method selection cannot be empty.');
        }

        $unique = [];

        foreach ($methods as $method) {
            self::assertDeliveryMethod($method);

            if (! in_array($method, $unique, true)) {
                $unique[] = $method;
            }
        }

        $clone = clone $this;
        $clone->deliveryMethodsSelection = $unique;
        $clone->explicitDeliverySelected = true;

        return $clone;
    }

    public function toBrowser(): self
    {
        $clone = clone $this;

        if (! $clone->explicitDeliverySelected) {
            $clone->deliveryMethodsSelection = [DeliveryMethod::Browser];
            $clone->explicitDeliverySelected = true;
        } elseif (! in_array(DeliveryMethod::Browser, $clone->deliveryMethodsSelection, true)) {
            $clone->deliveryMethodsSelection[] = DeliveryMethod::Browser;
        }

        return $clone;
    }

    public function toServer(): self
    {
        $clone = clone $this;

        if (! $clone->explicitDeliverySelected) {
            $clone->deliveryMethodsSelection = [DeliveryMethod::Server];
            $clone->explicitDeliverySelected = true;
        } elseif (! in_array(DeliveryMethod::Server, $clone->deliveryMethodsSelection, true)) {
            $clone->deliveryMethodsSelection[] = DeliveryMethod::Server;
        }

        return $clone;
    }

    public function toBoth(): self
    {
        return $this->via([DeliveryMethod::Browser, DeliveryMethod::Server]);
    }

    public function deferBrowser(): self
    {
        $clone = clone $this;
        $clone->deferBrowserFlag = true;

        return $clone;
    }

    public function queued(): self
    {
        $clone = clone $this;
        $clone->queueOverrideFlag = true;

        return $clone;
    }

    public function sync(): self
    {
        $clone = clone $this;
        $clone->queueOverrideFlag = false;

        return $clone;
    }

    public function payload(): ConversionPayload
    {
        $drivers = $this->driversOverride ?? $this->defaults->drivers;
        $deliveryMethods = $this->deliveryMethodsSelection;

        if ($this->deferBrowserFlag && ! in_array(DeliveryMethod::Browser, $deliveryMethods, true)) {
            array_unshift($deliveryMethods, DeliveryMethod::Browser);
        }

        $customer = $this->customerResolver !== null
            ? $this->customerResolver->resolve($this->customerData)
            : $this->customerData;

        return new ConversionPayload(
            event: $this->event,
            eventId: $this->eventIdValue,
            occurredAt: $this->occurredAtValue,
            source: $this->sourceValue,
            value: $this->valueAmount,
            currency: $this->currencyCode,
            contents: $this->contentItems,
            contentIds: $this->contentIdsList,
            contentType: $this->contentTypeValue,
            contentName: $this->contentNameValue,
            searchTerm: $this->searchTermValue,
            orderId: $this->orderIdValue,
            sourceUrl: $this->sourceUrlValue,
            referrer: $this->referrerValue,
            customer: $customer,
            customParameters: $this->customParametersMap,
            drivers: $drivers,
            destinations: $this->destinationOverrides,
            deliveryMethods: $deliveryMethods,
            deferBrowser: $this->deferBrowserFlag,
            queueOverride: $this->queueOverrideFlag,
        );
    }

    private static function assertDriver(mixed $driver): void
    {
        if (! $driver instanceof Driver) {
            throw new InvalidDriverSelectionException('Every selected driver must be an instance of '.Driver::class.'.');
        }
    }

    private static function assertDeliveryMethod(mixed $method): void
    {
        if (! $method instanceof DeliveryMethod) {
            throw new InvalidDriverSelectionException('Every delivery method must be an instance of '.DeliveryMethod::class.'.');
        }
    }

    public function dispatch(): DispatchReport
    {
        return ($this->onDispatch)($this->payload());
    }

    public function send(): DispatchReport
    {
        return $this->dispatch();
    }

    public function defer(): DispatchReport
    {
        return ($this->onDefer)($this->payload());
    }

    public function flash(): DispatchReport
    {
        return $this->defer();
    }
}

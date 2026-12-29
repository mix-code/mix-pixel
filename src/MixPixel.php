<?php

namespace MixCode\MixPixel;

use MixCode\MixPixel\Core\Contracts\ConversionTracker;
use MixCode\MixPixel\Core\Contracts\CustomerDataResolver;
use MixCode\MixPixel\Core\Contracts\DriverContract;
use MixCode\MixPixel\Core\Contracts\DriverRegistry;
use MixCode\MixPixel\Core\Contracts\EventIdGenerator;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Data\DispatchReport;
use MixCode\MixPixel\Core\Delivery\BrowserEventCollector;
use MixCode\MixPixel\Core\Delivery\CoreDispatcher;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Tracking\ConversionBuilder;
use MixCode\MixPixel\Core\Tracking\DefaultsResolver;
use MixCode\MixPixel\Laravel\Support\BrowserScriptRenderer;

final class MixPixel implements ConversionTracker
{
    public function __construct(
        private readonly DefaultsResolver $defaultsResolver,
        private readonly CoreDispatcher $dispatcher,
        private readonly DriverRegistry $registry,
        private readonly BrowserEventCollector $browserCollector,
        private readonly BrowserScriptRenderer $scriptRenderer,
        private readonly EventIdGenerator $eventIdGenerator,
        private readonly ?CustomerDataResolver $customerResolver = null,
    ) {}

    public function track(
        ConversionEvent|CustomEvent $event,
        ?float $value = null,
        ?string $currency = null,
    ): ConversionBuilder {
        return new ConversionBuilder(
            event: $event,
            defaults: $this->defaultsResolver->resolve(),
            generatedEventId: $this->eventIdGenerator->generate(),
            onDispatch: fn (ConversionPayload $payload): DispatchReport => $this->dispatcher->dispatch($payload),
            onDefer: fn (ConversionPayload $payload): DispatchReport => $this->dispatcher->defer($payload),
            value: $value,
            currency: $currency,
            customerResolver: $this->customerResolver,
        );
    }

    public function withoutAutoPageView(): void
    {
        $this->browserCollector->suppressAutoPageView();
    }

    public function withAutoPageView(): void
    {
        $this->browserCollector->enableAutoPageView();
    }

    public function registerDriver(DriverContract $driver): void
    {
        $this->registry->register($driver);
    }

    public function registry(): DriverRegistry
    {
        return $this->registry;
    }

    public function browserCollector(): BrowserEventCollector
    {
        return $this->browserCollector;
    }

    public function renderScripts(): string
    {
        return $this->scriptRenderer->renderScripts();
    }

    public function renderEvents(): string
    {
        return $this->scriptRenderer->renderEvents();
    }
}

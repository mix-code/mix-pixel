<?php

namespace MixCode\MixPixel\Laravel\Support;

use DateTimeImmutable;
use Illuminate\Contracts\Container\Container;
use MixCode\MixPixel\Core\Contracts\BrowserDriver;
use MixCode\MixPixel\Core\Contracts\ConfigurationSource;
use MixCode\MixPixel\Core\Contracts\CustomerDataResolver;
use MixCode\MixPixel\Core\Contracts\DriverRegistry;
use MixCode\MixPixel\Core\Contracts\EventIdGenerator;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Delivery\BrowserEventCollector;
use MixCode\MixPixel\Core\Delivery\CoreDispatcher;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Core\Tracking\DefaultsResolver;
use MixCode\MixPixel\Core\Tracking\DestinationResolver;

final class BrowserScriptRenderer
{
    public function __construct(
        private readonly ConfigurationSource $configuration,
        private readonly DriverRegistry $registry,
        private readonly DestinationResolver $destinations,
        private readonly BrowserEventCollector $collector,
        private readonly ?DefaultsResolver $defaultsResolver = null,
        private readonly ?CoreDispatcher $dispatcher = null,
        private readonly ?EventIdGenerator $eventIdGenerator = null,
        private readonly ?CustomerDataResolver $customerResolver = null,
        private readonly ?Container $container = null,
    ) {}

    public function renderScripts(): string
    {
        if (! $this->configuration->isEnabled()) {
            return '';
        }

        $output = [];

        foreach ($this->registry->all() as $driverInstance) {
            if (! $driverInstance instanceof BrowserDriver) {
                continue;
            }

            $driver = $driverInstance->driver();
            $seenPixels = [];

            foreach ($this->destinations->availableDestinations($driver) as $destinationName) {
                $destination = $this->destinations->resolve($driver, $destinationName);

                if (! $destination->isConfiguredForBrowser() || $destination->pixelId === null) {
                    continue;
                }

                if (in_array($destination->pixelId, $seenPixels, true)) {
                    continue;
                }

                $seenPixels[] = $destination->pixelId;
                $script = trim($driverInstance->renderBaseScript($destination));

                if ($script !== '') {
                    $output[] = $script;
                }
            }
        }

        return implode("\n", $output);
    }

    public function renderEvents(): string
    {
        if ($this->configuration->isEnabled()) {
            $this->dispatchAutoPageViewIfEligible();
        }

        $events = $this->collector->consume();

        if (! $this->configuration->isEnabled() || $events === []) {
            return '';
        }

        $multiplePixelsByDriver = $this->detectMultiplePixelsPerDriver();
        $output = [];

        foreach ($events as $payload) {
            foreach ($payload->drivers as $driver) {
                $driverInstance = $this->registry->get($driver);

                if (! $driverInstance instanceof BrowserDriver) {
                    continue;
                }

                $destination = $this->destinations->resolve($driver, $payload->destinationFor($driver));

                if (! $destination->isConfiguredForBrowser()) {
                    continue;
                }

                $script = trim($driverInstance->renderEventScript(
                    payload: $payload,
                    destination: $destination,
                    multiplePixels: $multiplePixelsByDriver[$driver->value] ?? false,
                ));

                if ($script !== '') {
                    $output[] = $script;
                }
            }
        }

        return implode("\n", $output);
    }

    private function dispatchAutoPageViewIfEligible(): void
    {
        if (
            $this->defaultsResolver === null
            || $this->dispatcher === null
            || $this->eventIdGenerator === null
            || ! $this->configuration->isAutoPageViewEnabled()
            || $this->collector->isAutoPageViewSuppressed()
            || $this->collector->hasHandledAutoPageView()
        ) {
            return;
        }

        $this->collector->markAutoPageViewHandled();

        $defaults = $this->defaultsResolver->resolve();
        $deliveryMethods = $this->configuration->autoPageViewDeliveryMethods();

        if ($deliveryMethods === []) {
            return;
        }

        $eligibleDrivers = [];

        foreach ($defaults->drivers as $driver) {
            $destination = $this->destinations->resolve($driver);

            if ($destination->enabled && $destination->autoPageView) {
                $eligibleDrivers[] = $driver;
            }
        }

        if ($eligibleDrivers === []) {
            return;
        }

        $sourceUrl = null;
        $referrer = null;

        if ($this->container !== null && $this->container->bound('request')) {
            $request = $this->container->make('request');
            $sourceUrl = $request->fullUrl();
            $rawReferrer = $request->headers->get('referer');
            $referrer = is_string($rawReferrer) && trim($rawReferrer) !== '' ? trim($rawReferrer) : null;
        }

        $customer = $this->customerResolver?->resolve();

        $payload = new ConversionPayload(
            event: ConversionEvent::PageView,
            eventId: $this->eventIdGenerator->generate(),
            occurredAt: new DateTimeImmutable,
            source: EventSource::Website,
            sourceUrl: $sourceUrl,
            referrer: $referrer,
            customer: $customer,
            drivers: $eligibleDrivers,
            deliveryMethods: $deliveryMethods,
        );

        $this->dispatcher->dispatch($payload);
    }

    /**
     * @return array<string, bool>
     */
    private function detectMultiplePixelsPerDriver(): array
    {
        $map = [];

        foreach ($this->registry->all() as $driverInstance) {
            if (! $driverInstance instanceof BrowserDriver) {
                continue;
            }

            $driver = $driverInstance->driver();
            $pixels = [];

            foreach ($this->destinations->availableDestinations($driver) as $destinationName) {
                $destination = $this->destinations->resolve($driver, $destinationName);

                if ($destination->isConfiguredForBrowser() && $destination->pixelId !== null && ! in_array($destination->pixelId, $pixels, true)) {
                    $pixels[] = $destination->pixelId;
                }
            }

            $map[$driver->value] = count($pixels) > 1;
        }

        return $map;
    }
}

<?php

namespace MixCode\MixPixel\Laravel\Support;

use MixCode\MixPixel\Core\Contracts\BrowserDriver;
use MixCode\MixPixel\Core\Contracts\ConfigurationSource;
use MixCode\MixPixel\Core\Contracts\DriverRegistry;
use MixCode\MixPixel\Core\Delivery\BrowserEventCollector;
use MixCode\MixPixel\Core\Tracking\DestinationResolver;

final class BrowserScriptRenderer
{
    public function __construct(
        private readonly ConfigurationSource $configuration,
        private readonly DriverRegistry $registry,
        private readonly DestinationResolver $destinations,
        private readonly BrowserEventCollector $collector,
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

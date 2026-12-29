<?php

namespace MixCode\MixPixel\Core\Delivery;

use Closure;
use MixCode\MixPixel\Core\Contracts\BrowserDriver;
use MixCode\MixPixel\Core\Contracts\ConfigurationSource;
use MixCode\MixPixel\Core\Contracts\DeferredEventStore;
use MixCode\MixPixel\Core\Contracts\DriverRegistry;
use MixCode\MixPixel\Core\Contracts\ServerDeliveryTransport;
use MixCode\MixPixel\Core\Contracts\ServerDriver;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Data\DispatchReport;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Exceptions\MissingSessionException;
use MixCode\MixPixel\Core\Tracking\DestinationResolver;

final class CoreDispatcher
{
    /**
     * @param  (Closure(DispatchReport): void)|null  $onDispatched
     * @param  (Closure(DeliveryResult): void)|null  $onServerResult
     */
    public function __construct(
        private readonly ConfigurationSource $configuration,
        private readonly DriverRegistry $registry,
        private readonly DestinationResolver $destinations,
        private readonly BrowserEventCollector $browserCollector,
        private readonly DeferredEventStore $deferredStore,
        private readonly ServerDeliveryTransport $serverTransport,
        private ?Closure $onDispatched = null,
        private ?Closure $onServerResult = null,
    ) {}

    /**
     * @param  Closure(DispatchReport): void  $callback
     */
    public function setOnDispatched(Closure $callback): void
    {
        $this->onDispatched = $callback;
    }

    /**
     * @param  Closure(DeliveryResult): void  $callback
     */
    public function setOnServerResult(Closure $callback): void
    {
        $this->onServerResult = $callback;
    }

    public function dispatch(ConversionPayload $payload): DispatchReport
    {
        return $this->execute($payload, forceDeferBrowser: false);
    }

    public function defer(ConversionPayload $payload): DispatchReport
    {
        return $this->execute(
            $payload->withDeliveryMethods([DeliveryMethod::Browser]),
            forceDeferBrowser: true,
        );
    }

    private function execute(ConversionPayload $payload, bool $forceDeferBrowser): DispatchReport
    {
        $results = [];
        $shouldDeferBrowser = $forceDeferBrowser || $payload->deferBrowser;

        if (! $this->configuration->isEnabled()) {
            foreach ($payload->drivers as $driver) {
                $destination = $this->destinations->resolve($driver, $payload->destinationFor($driver));

                foreach ($payload->deliveryMethods as $method) {
                    $results[] = DeliveryResult::skipped(
                        driver: $driver,
                        destination: $destination->name,
                        eventName: $payload->eventName(),
                        eventId: $payload->eventId,
                        method: $method,
                        message: 'MixPixel is globally disabled.',
                        errorCode: 'globally_disabled',
                    );
                }
            }

            return $this->finalizeReport($payload, $results);
        }

        foreach ($payload->drivers as $driver) {
            $destination = $this->destinations->resolve($driver, $payload->destinationFor($driver));
            $driverInstance = $this->registry->get($driver);

            foreach ($payload->deliveryMethods as $method) {
                if ($method === DeliveryMethod::Browser) {
                    $results[] = $this->handleBrowser(
                        payload: $payload,
                        destination: $destination,
                        driverInstance: $driverInstance,
                        defer: $shouldDeferBrowser,
                    );
                } else {
                    $serverResult = $this->handleServer(
                        payload: $payload,
                        destination: $destination,
                        driverInstance: $driverInstance,
                    );
                    $results[] = $serverResult;

                    if ($this->onServerResult !== null) {
                        ($this->onServerResult)($serverResult);
                    }
                }
            }
        }

        return $this->finalizeReport($payload, $results);
    }

    private function handleBrowser(
        ConversionPayload $payload,
        DestinationConfig $destination,
        mixed $driverInstance,
        bool $defer,
    ): DeliveryResult {
        if (! $destination->enabled) {
            return DeliveryResult::skipped(
                driver: $destination->driver,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Browser,
                message: 'Driver or destination is disabled.',
                errorCode: 'driver_disabled',
            );
        }

        if (! $destination->isConfiguredForBrowser()) {
            return DeliveryResult::invalidConfiguration(
                driver: $destination->driver,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Browser,
                message: 'Missing pixel_id for browser delivery.',
                errorCode: 'missing_pixel_id',
            );
        }

        if (! $driverInstance instanceof BrowserDriver) {
            return DeliveryResult::unsupported(
                driver: $destination->driver,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Browser,
                message: 'Driver does not support browser delivery.',
                errorCode: 'browser_unsupported',
            );
        }

        $browserPayload = $payload
            ->forDeferredBrowser()
            ->withDrivers([$destination->driver]);

        if ($defer) {
            if (! $this->deferredStore->isAvailable()) {
                if ($this->configuration->missingSessionBehavior() === 'throw') {
                    throw new MissingSessionException(
                        'Cannot defer browser conversion event because no session is attached to the current request.'
                    );
                }

                return DeliveryResult::skipped(
                    driver: $destination->driver,
                    destination: $destination->name,
                    eventName: $payload->eventName(),
                    eventId: $payload->eventId,
                    method: DeliveryMethod::Browser,
                    message: 'Session is unavailable for deferred browser event storage.',
                    errorCode: 'missing_session',
                );
            }

            $this->deferredStore->push($browserPayload);

            return DeliveryResult::deferred(
                driver: $destination->driver,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                message: 'Browser event flashed to session for next request.',
            );
        }

        $this->browserCollector->push($browserPayload);

        return DeliveryResult::collected(
            driver: $destination->driver,
            destination: $destination->name,
            eventName: $payload->eventName(),
            eventId: $payload->eventId,
            message: 'Browser event collected for rendering in current response.',
        );
    }

    private function handleServer(
        ConversionPayload $payload,
        DestinationConfig $destination,
        mixed $driverInstance,
    ): DeliveryResult {
        if (! $destination->enabled) {
            return DeliveryResult::skipped(
                driver: $destination->driver,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'Driver or destination is disabled.',
                errorCode: 'driver_disabled',
            );
        }

        if (! $destination->isConfiguredForServer()) {
            return DeliveryResult::invalidConfiguration(
                driver: $destination->driver,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'Missing pixel_id or access_token for server delivery.',
                errorCode: 'missing_credentials',
            );
        }

        if (! $destination->hasValidTestEventsConfig()) {
            return DeliveryResult::invalidConfiguration(
                driver: $destination->driver,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'Test Events is enabled without a valid event_code.',
                errorCode: 'missing_test_event_code',
            );
        }

        if (! $driverInstance instanceof ServerDriver) {
            return DeliveryResult::unsupported(
                driver: $destination->driver,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'Driver does not support server delivery.',
                errorCode: 'server_unsupported',
            );
        }

        return $this->serverTransport->deliver($driverInstance, $payload, $destination);
    }

    /**
     * @param  list<DeliveryResult>  $results
     */
    private function finalizeReport(ConversionPayload $payload, array $results): DispatchReport
    {
        $report = new DispatchReport(
            eventId: $payload->eventId,
            eventName: $payload->eventName(),
            results: $results,
        );

        if ($this->onDispatched !== null) {
            ($this->onDispatched)($report);
        }

        return $report;
    }
}

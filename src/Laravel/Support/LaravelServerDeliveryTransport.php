<?php

namespace MixCode\MixPixel\Laravel\Support;

use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use MixCode\MixPixel\Core\Contracts\ServerDeliveryTransport;
use MixCode\MixPixel\Core\Contracts\ServerDriver;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Laravel\Jobs\SendServerConversionJob;

final class LaravelServerDeliveryTransport implements ServerDeliveryTransport
{
    public function __construct(
        private readonly ConfigRepositoryAdapter $configuration,
        private readonly BusDispatcher $bus,
    ) {}

    public function deliver(
        ServerDriver $driver,
        ConversionPayload $payload,
        DestinationConfig $destination,
    ): DeliveryResult {
        $shouldQueue = $payload->queueOverride ?? $this->configuration->isQueueEnabled();

        if (! $shouldQueue) {
            return $driver->send($payload, $destination);
        }

        $queueConfig = $this->configuration->queueConfig();

        if ($this->configuration->isSyncQueueConnection($queueConfig['connection'])) {
            return $driver->send($payload, $destination);
        }

        $job = new SendServerConversionJob(
            payloadData: $payload->toArray(),
            driverValue: $destination->driver->value,
            destinationName: $destination->name,
            tries: $queueConfig['tries'],
            backoffSeconds: $queueConfig['backoff'],
        );

        if ($queueConfig['connection'] !== null) {
            $job->onConnection($queueConfig['connection']);
        }

        if ($queueConfig['queue'] !== null) {
            $job->onQueue($queueConfig['queue']);
        }

        $this->bus->dispatch($job);

        return DeliveryResult::queued(
            driver: $destination->driver,
            destination: $destination->name,
            eventName: $payload->eventName(),
            eventId: $payload->eventId,
            message: 'Server conversion queued for asynchronous delivery.',
        );
    }
}

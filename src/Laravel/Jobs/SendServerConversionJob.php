<?php

namespace MixCode\MixPixel\Laravel\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use MixCode\MixPixel\Core\Contracts\DriverRegistry;
use MixCode\MixPixel\Core\Contracts\ServerDriver;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Exceptions\MixPixelException;
use MixCode\MixPixel\Core\Exceptions\TransientDeliveryException;
use MixCode\MixPixel\Core\Tracking\DestinationResolver;
use MixCode\MixPixel\Laravel\Events\ServerDeliveryCompleted;
use MixCode\MixPixel\Laravel\Events\ServerDeliveryFailed;

final class SendServerConversionJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /**
     * @param  array<string, mixed>  $payloadData
     * @param  list<int>  $backoffSeconds
     */
    public function __construct(
        public readonly array $payloadData,
        public readonly string $driverValue,
        public readonly string $destinationName,
        public int $tries = 3,
        public readonly array $backoffSeconds = [10, 60, 300],
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return $this->backoffSeconds;
    }

    public function handle(
        DriverRegistry $registry,
        DestinationResolver $destinations,
        Dispatcher $events,
    ): void {
        $payload = ConversionPayload::fromArray($this->payloadData);
        $driver = Driver::from($this->driverValue);
        $destination = $destinations->resolve($driver, $this->destinationName);

        if (! $destination->enabled) {
            return;
        }

        $driverInstance = $registry->get($driver);

        if (! $driverInstance instanceof ServerDriver) {
            $result = DeliveryResult::unsupported(
                driver: $driver,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'Driver does not support server delivery.',
                errorCode: 'server_unsupported',
            );

            $events->dispatch(new ServerDeliveryFailed($result));
            $this->fail(new MixPixelException($result->message ?? 'Driver does not support server delivery.'));

            return;
        }

        $result = $driverInstance->send($payload, $destination);

        if ($result->status === DeliveryStatus::Delivered) {
            $events->dispatch(new ServerDeliveryCompleted($result));

            return;
        }

        if ($result->status === DeliveryStatus::Failed && $result->isTransient) {
            $events->dispatch(new ServerDeliveryFailed($result));

            throw new TransientDeliveryException($result);
        }

        $events->dispatch(new ServerDeliveryFailed($result));
        $this->fail(new MixPixelException($result->message ?? 'Permanent server delivery failure.'));
    }
}

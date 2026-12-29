<?php

namespace MixCode\MixPixel\Core\Data;

use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;

final readonly class DispatchReport
{
    /**
     * @param  list<DeliveryResult>  $results
     */
    public function __construct(
        public string $eventId,
        public string $eventName,
        private array $results,
    ) {}

    /**
     * @return list<DeliveryResult>
     */
    public function all(): array
    {
        return $this->results;
    }

    /**
     * @return list<DeliveryResult>
     */
    public function forDriver(Driver $driver): array
    {
        return array_values(array_filter(
            $this->results,
            static fn (DeliveryResult $result): bool => $result->driver === $driver,
        ));
    }

    /**
     * @return list<DeliveryResult>
     */
    public function forMethod(DeliveryMethod $method): array
    {
        return array_values(array_filter(
            $this->results,
            static fn (DeliveryResult $result): bool => $result->method === $method,
        ));
    }

    public function hasFailures(): bool
    {
        foreach ($this->results as $result) {
            if ($result->status->isFailure()) {
                return true;
            }
        }

        return false;
    }

    public function allSucceeded(): bool
    {
        if ($this->results === []) {
            return false;
        }

        foreach ($this->results as $result) {
            if (! $result->status->isSuccessful()) {
                return false;
            }
        }

        return true;
    }

    public function isSuccessful(): bool
    {
        return ! $this->hasFailures();
    }

    /**
     * @return array{
     *     event_id: string,
     *     event_name: string,
     *     has_failures: bool,
     *     results: list<array{
     *         driver: string,
     *         destination: string,
     *         event_name: string,
     *         event_id: string,
     *         method: string,
     *         status: string,
     *         error_code: string|null,
     *         message: string|null,
     *         is_transient: bool,
     *         http_status: int|null,
     *         duration_ms: float|null,
     *     }>,
     * }
     */
    public function toDiagnosticArray(): array
    {
        return [
            'event_id' => $this->eventId,
            'event_name' => $this->eventName,
            'has_failures' => $this->hasFailures(),
            'results' => array_map(
                static fn (DeliveryResult $result): array => $result->toDiagnosticArray(),
                $this->results,
            ),
        ];
    }
}

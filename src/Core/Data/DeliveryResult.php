<?php

namespace MixCode\MixPixel\Core\Data;

use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;

final readonly class DeliveryResult
{
    public function __construct(
        public Driver $driver,
        public string $destination,
        public string $eventName,
        public string $eventId,
        public DeliveryMethod $method,
        public DeliveryStatus $status,
        public ?string $message = null,
        public ?string $errorCode = null,
        public bool $isTransient = false,
        public ?float $durationMs = null,
        public ?int $httpStatus = null,
    ) {}

    public static function delivered(
        Driver $driver,
        string $destination,
        string $eventName,
        string $eventId,
        ?float $durationMs = null,
        ?int $httpStatus = 200,
        ?string $message = null,
    ): self {
        return new self(
            driver: $driver,
            destination: $destination,
            eventName: $eventName,
            eventId: $eventId,
            method: DeliveryMethod::Server,
            status: DeliveryStatus::Delivered,
            message: $message,
            durationMs: $durationMs,
            httpStatus: $httpStatus,
        );
    }

    public static function collected(
        Driver $driver,
        string $destination,
        string $eventName,
        string $eventId,
        ?string $message = null,
    ): self {
        return new self(
            driver: $driver,
            destination: $destination,
            eventName: $eventName,
            eventId: $eventId,
            method: DeliveryMethod::Browser,
            status: DeliveryStatus::Collected,
            message: $message,
        );
    }

    public static function deferred(
        Driver $driver,
        string $destination,
        string $eventName,
        string $eventId,
        ?string $message = null,
    ): self {
        return new self(
            driver: $driver,
            destination: $destination,
            eventName: $eventName,
            eventId: $eventId,
            method: DeliveryMethod::Browser,
            status: DeliveryStatus::Deferred,
            message: $message,
        );
    }

    public static function queued(
        Driver $driver,
        string $destination,
        string $eventName,
        string $eventId,
        ?string $message = null,
    ): self {
        return new self(
            driver: $driver,
            destination: $destination,
            eventName: $eventName,
            eventId: $eventId,
            method: DeliveryMethod::Server,
            status: DeliveryStatus::Queued,
            message: $message,
        );
    }

    public static function skipped(
        Driver $driver,
        string $destination,
        string $eventName,
        string $eventId,
        DeliveryMethod $method,
        ?string $message = null,
        ?string $errorCode = null,
    ): self {
        return new self(
            driver: $driver,
            destination: $destination,
            eventName: $eventName,
            eventId: $eventId,
            method: $method,
            status: DeliveryStatus::Skipped,
            message: $message,
            errorCode: $errorCode,
        );
    }

    public static function failed(
        Driver $driver,
        string $destination,
        string $eventName,
        string $eventId,
        DeliveryMethod $method,
        ?string $message = null,
        ?string $errorCode = null,
        bool $isTransient = false,
        ?float $durationMs = null,
        ?int $httpStatus = null,
    ): self {
        return new self(
            driver: $driver,
            destination: $destination,
            eventName: $eventName,
            eventId: $eventId,
            method: $method,
            status: DeliveryStatus::Failed,
            message: $message,
            errorCode: $errorCode,
            isTransient: $isTransient,
            durationMs: $durationMs,
            httpStatus: $httpStatus,
        );
    }

    public static function unsupported(
        Driver $driver,
        string $destination,
        string $eventName,
        string $eventId,
        DeliveryMethod $method,
        ?string $message = null,
        ?string $errorCode = null,
    ): self {
        return new self(
            driver: $driver,
            destination: $destination,
            eventName: $eventName,
            eventId: $eventId,
            method: $method,
            status: DeliveryStatus::Unsupported,
            message: $message,
            errorCode: $errorCode,
        );
    }

    public static function invalidConfiguration(
        Driver $driver,
        string $destination,
        string $eventName,
        string $eventId,
        DeliveryMethod $method,
        ?string $message = null,
        ?string $errorCode = null,
    ): self {
        return new self(
            driver: $driver,
            destination: $destination,
            eventName: $eventName,
            eventId: $eventId,
            method: $method,
            status: DeliveryStatus::InvalidConfiguration,
            message: $message,
            errorCode: $errorCode,
        );
    }

    /**
     * Safe diagnostic representation guaranteed free of tokens and customer PII.
     *
     * @return array{
     *     driver: string,
     *     destination: string,
     *     event_name: string,
     *     event_id: string,
     *     method: string,
     *     status: string,
     *     error_code: string|null,
     *     message: string|null,
     *     is_transient: bool,
     *     http_status: int|null,
     *     duration_ms: float|null,
     * }
     */
    public function toDiagnosticArray(): array
    {
        return [
            'driver' => $this->driver->value,
            'destination' => $this->destination,
            'event_name' => $this->eventName,
            'event_id' => $this->eventId,
            'method' => $this->method->value,
            'status' => $this->status->value,
            'error_code' => $this->errorCode,
            'message' => $this->message,
            'is_transient' => $this->isTransient,
            'http_status' => $this->httpStatus,
            'duration_ms' => $this->durationMs,
        ];
    }
}

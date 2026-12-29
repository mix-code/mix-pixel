<?php

namespace MixCode\MixPixel\Core\Contracts;

use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;

interface ConfigurationSource
{
    public function isEnabled(): bool;

    /**
     * @return array<string, mixed>
     */
    public function rawDefaults(): array;

    /**
     * @return array<string, mixed>
     */
    public function rawDriverConfig(Driver $driver): array;

    public function isQueueEnabled(): bool;

    public function missingSessionBehavior(): string;

    /**
     * @return array{timeout: int, connect_timeout: int}
     */
    public function httpConfig(): array;

    public function isAutoPageViewEnabled(): bool;

    /**
     * @return list<DeliveryMethod>
     */
    public function autoPageViewDeliveryMethods(): array;
}

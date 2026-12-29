<?php

namespace MixCode\MixPixel\Core\Data;

use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;

final readonly class ResolvedDefaults
{
    /**
     * @param  list<Driver>  $drivers
     * @param  list<DeliveryMethod>  $deliveryMethods
     */
    public function __construct(
        public array $drivers,
        public array $deliveryMethods,
        public EventSource $source,
        public ?string $currency = null,
    ) {}
}

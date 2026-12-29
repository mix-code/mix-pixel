<?php

namespace MixCode\MixPixel\Laravel\Events;

use MixCode\MixPixel\Core\Data\DeliveryResult;

final readonly class ServerDeliveryFailed
{
    public function __construct(
        public DeliveryResult $result,
    ) {}
}

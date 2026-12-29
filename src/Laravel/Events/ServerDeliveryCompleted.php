<?php

namespace MixCode\MixPixel\Laravel\Events;

use MixCode\MixPixel\Core\Data\DeliveryResult;

final readonly class ServerDeliveryCompleted
{
    public function __construct(
        public DeliveryResult $result,
    ) {}
}

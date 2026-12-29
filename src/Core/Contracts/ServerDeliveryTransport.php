<?php

namespace MixCode\MixPixel\Core\Contracts;

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DestinationConfig;

interface ServerDeliveryTransport
{
    public function deliver(
        ServerDriver $driver,
        ConversionPayload $payload,
        DestinationConfig $destination,
    ): DeliveryResult;
}

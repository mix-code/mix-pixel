<?php

namespace MixCode\MixPixel\Core\Contracts;

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DestinationConfig;

interface ServerDriver extends DriverContract
{
    public function send(ConversionPayload $payload, DestinationConfig $destination): DeliveryResult;
}

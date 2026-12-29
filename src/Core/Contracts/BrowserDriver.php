<?php

namespace MixCode\MixPixel\Core\Contracts;

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DestinationConfig;

interface BrowserDriver extends DriverContract
{
    public function renderBaseScript(DestinationConfig $destination): string;

    public function renderEventScript(
        ConversionPayload $payload,
        DestinationConfig $destination,
        bool $multiplePixels = false,
    ): string;
}

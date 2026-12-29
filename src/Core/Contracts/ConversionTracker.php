<?php

namespace MixCode\MixPixel\Core\Contracts;

use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Tracking\ConversionBuilder;

interface ConversionTracker
{
    public function track(
        ConversionEvent|CustomEvent $event,
        ?float $value = null,
        ?string $currency = null,
    ): ConversionBuilder;
}

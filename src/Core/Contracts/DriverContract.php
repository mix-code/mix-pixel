<?php

namespace MixCode\MixPixel\Core\Contracts;

use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;

interface DriverContract
{
    public function driver(): Driver;

    /**
     * @return list<DeliveryMethod>
     */
    public function capabilities(): array;
}

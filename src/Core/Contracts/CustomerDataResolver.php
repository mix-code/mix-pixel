<?php

namespace MixCode\MixPixel\Core\Contracts;

use MixCode\MixPixel\Core\Data\CustomerData;

interface CustomerDataResolver
{
    public function resolve(?CustomerData $explicit = null): ?CustomerData;
}

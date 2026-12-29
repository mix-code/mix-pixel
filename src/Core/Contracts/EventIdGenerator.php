<?php

namespace MixCode\MixPixel\Core\Contracts;

interface EventIdGenerator
{
    public function generate(): string;
}

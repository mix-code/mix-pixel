<?php

namespace MixCode\MixPixel\Core\Contracts;

use MixCode\MixPixel\Core\Data\ConversionPayload;

interface DeferredEventStore
{
    public function push(ConversionPayload $payload): void;

    /**
     * @return list<ConversionPayload>
     */
    public function consumeAll(): array;

    /**
     * @return list<ConversionPayload>
     */
    public function peek(): array;

    public function isAvailable(): bool;
}

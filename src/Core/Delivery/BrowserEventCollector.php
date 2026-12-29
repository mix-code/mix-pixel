<?php

namespace MixCode\MixPixel\Core\Delivery;

use MixCode\MixPixel\Core\Data\ConversionPayload;

final class BrowserEventCollector
{
    /**
     * @var list<ConversionPayload>
     */
    private array $events = [];

    public function push(ConversionPayload $payload): void
    {
        $this->events[] = $payload;
    }

    /**
     * @return list<ConversionPayload>
     */
    public function all(): array
    {
        return $this->events;
    }

    /**
     * Returns all collected events in insertion order and clears the buffer.
     *
     * @return list<ConversionPayload>
     */
    public function consume(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    public function isEmpty(): bool
    {
        return $this->events === [];
    }

    public function clear(): void
    {
        $this->events = [];
    }
}

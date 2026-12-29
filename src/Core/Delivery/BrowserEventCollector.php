<?php

namespace MixCode\MixPixel\Core\Delivery;

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Enums\ConversionEvent;

final class BrowserEventCollector
{
    /**
     * @var list<ConversionPayload>
     */
    private array $events = [];

    private bool $autoPageViewSuppressed = false;

    private bool $autoPageViewHandled = false;

    public function push(ConversionPayload $payload): void
    {
        if ($payload->event === ConversionEvent::PageView) {
            $this->autoPageViewHandled = true;
        }

        $this->events[] = $payload;
    }

    public function suppressAutoPageView(): void
    {
        $this->autoPageViewSuppressed = true;
    }

    public function enableAutoPageView(): void
    {
        $this->autoPageViewSuppressed = false;
    }

    public function isAutoPageViewSuppressed(): bool
    {
        return $this->autoPageViewSuppressed;
    }

    public function markAutoPageViewHandled(): void
    {
        $this->autoPageViewHandled = true;
    }

    public function hasHandledAutoPageView(): bool
    {
        return $this->autoPageViewHandled;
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

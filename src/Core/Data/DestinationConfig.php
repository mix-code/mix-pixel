<?php

namespace MixCode\MixPixel\Core\Data;

use MixCode\MixPixel\Core\Enums\Driver;

final readonly class DestinationConfig
{
    public function __construct(
        public Driver $driver,
        public string $name,
        public bool $enabled,
        public ?string $pixelId = null,
        public ?string $accessToken = null,
        public bool $testEventsEnabled = false,
        public ?string $testEventCode = null,
        public string $apiVersion = '',
        public string $baseUrl = '',
        public bool $autoPageView = false,
        public int $timeout = 10,
        public int $connectTimeout = 5,
    ) {}

    public function isConfiguredForBrowser(): bool
    {
        return $this->enabled && $this->pixelId !== null && trim($this->pixelId) !== '';
    }

    public function isConfiguredForServer(): bool
    {
        return $this->enabled
            && $this->pixelId !== null
            && trim($this->pixelId) !== ''
            && $this->accessToken !== null
            && trim($this->accessToken) !== '';
    }

    public function hasValidTestEventsConfig(): bool
    {
        if (! $this->testEventsEnabled) {
            return true;
        }

        return $this->testEventCode !== null && trim($this->testEventCode) !== '';
    }

    public function activeTestEventCode(): ?string
    {
        if (! $this->testEventsEnabled || ! $this->hasValidTestEventsConfig()) {
            return null;
        }

        return trim((string) $this->testEventCode);
    }
}

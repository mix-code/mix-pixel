<?php

namespace MixCode\MixPixel\Core\Delivery;

use MixCode\MixPixel\Core\Contracts\DriverContract;
use MixCode\MixPixel\Core\Contracts\DriverRegistry;
use MixCode\MixPixel\Core\Enums\Driver;

final class InMemoryDriverRegistry implements DriverRegistry
{
    /**
     * @var array<string, DriverContract>
     */
    private array $drivers = [];

    public function register(DriverContract $driver): void
    {
        $this->drivers[$driver->driver()->value] = $driver;
    }

    public function get(Driver $driver): ?DriverContract
    {
        return $this->drivers[$driver->value] ?? null;
    }

    public function has(Driver $driver): bool
    {
        return isset($this->drivers[$driver->value]);
    }

    /**
     * @return array<string, DriverContract>
     */
    public function all(): array
    {
        return $this->drivers;
    }
}

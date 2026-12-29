<?php

namespace MixCode\MixPixel\Core\Contracts;

use MixCode\MixPixel\Core\Enums\Driver;

interface DriverRegistry
{
    public function register(DriverContract $driver): void;

    public function get(Driver $driver): ?DriverContract;

    public function has(Driver $driver): bool;

    /**
     * @return array<string, DriverContract>
     */
    public function all(): array;
}

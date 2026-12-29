<?php

namespace MixCode\MixPixel\Core\Tracking;

use MixCode\MixPixel\Core\Contracts\ConfigurationSource;
use MixCode\MixPixel\Core\Data\ResolvedDefaults;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Core\Exceptions\InvalidConfigurationException;

final class DefaultsResolver
{
    public function __construct(
        private readonly ConfigurationSource $configuration,
    ) {}

    public function resolve(): ResolvedDefaults
    {
        $raw = $this->configuration->rawDefaults();

        return new ResolvedDefaults(
            drivers: $this->resolveDrivers($raw['drivers'] ?? null),
            deliveryMethods: $this->resolveDeliveryMethods($raw['delivery'] ?? null),
            source: $this->resolveSource($raw['source'] ?? null),
            currency: $this->resolveCurrency($raw['currency'] ?? null),
        );
    }

    /**
     * @return list<Driver>
     */
    private function resolveDrivers(mixed $raw): array
    {
        if ($raw === null) {
            return [Driver::Facebook, Driver::TikTok];
        }

        if (! is_array($raw)) {
            throw new InvalidConfigurationException('mix-pixel.defaults.drivers must be an array.');
        }

        $drivers = [];

        foreach ($raw as $entry) {
            $driver = match (true) {
                $entry instanceof Driver => $entry,
                is_string($entry) => Driver::tryFrom($entry),
                default => null,
            };

            if ($driver === null) {
                throw new InvalidConfigurationException(sprintf(
                    'Invalid driver value [%s] in mix-pixel.defaults.drivers.',
                    is_scalar($entry) ? (string) $entry : get_debug_type($entry),
                ));
            }

            if (! in_array($driver, $drivers, true)) {
                $drivers[] = $driver;
            }
        }

        return $drivers;
    }

    /**
     * @return list<DeliveryMethod>
     */
    private function resolveDeliveryMethods(mixed $raw): array
    {
        if ($raw === null) {
            return [DeliveryMethod::Browser, DeliveryMethod::Server];
        }

        if (! is_array($raw)) {
            throw new InvalidConfigurationException('mix-pixel.defaults.delivery must be an array.');
        }

        $methods = [];

        foreach ($raw as $entry) {
            $method = match (true) {
                $entry instanceof DeliveryMethod => $entry,
                is_string($entry) => DeliveryMethod::tryFrom($entry),
                default => null,
            };

            if ($method === null) {
                throw new InvalidConfigurationException(sprintf(
                    'Invalid delivery method [%s] in mix-pixel.defaults.delivery.',
                    is_scalar($entry) ? (string) $entry : get_debug_type($entry),
                ));
            }

            if (! in_array($method, $methods, true)) {
                $methods[] = $method;
            }
        }

        return $methods;
    }

    private function resolveSource(mixed $raw): EventSource
    {
        if ($raw === null) {
            return EventSource::Website;
        }

        $source = match (true) {
            $raw instanceof EventSource => $raw,
            is_string($raw) => EventSource::tryFrom($raw),
            default => null,
        };

        if ($source === null) {
            throw new InvalidConfigurationException(sprintf(
                'Invalid event source [%s] in mix-pixel.defaults.source.',
                is_scalar($raw) ? (string) $raw : get_debug_type($raw),
            ));
        }

        return $source;
    }

    private function resolveCurrency(mixed $raw): ?string
    {
        if ($raw === null || (is_string($raw) && trim($raw) === '')) {
            return null;
        }

        if (! is_string($raw)) {
            throw new InvalidConfigurationException('mix-pixel.defaults.currency must be a string or null.');
        }

        return strtoupper(trim($raw));
    }
}

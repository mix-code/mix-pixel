<?php

namespace MixCode\MixPixel\Core\Tracking;

use MixCode\MixPixel\Core\Contracts\ConfigurationSource;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Enums\Driver;

final class DestinationResolver
{
    public function __construct(
        private readonly ConfigurationSource $configuration,
    ) {}

    public function resolve(Driver $driver, ?string $destinationName = null): DestinationConfig
    {
        $driverConfig = $this->configuration->rawDriverConfig($driver);
        $http = $this->configuration->httpConfig();

        $defaultDestination = isset($driverConfig['default_destination']) && is_string($driverConfig['default_destination'])
            ? $driverConfig['default_destination']
            : 'default';

        $resolvedName = $destinationName !== null && trim($destinationName) !== ''
            ? trim($destinationName)
            : $defaultDestination;

        $destinations = is_array($driverConfig['destinations'] ?? null)
            ? $driverConfig['destinations']
            : [];

        $entry = is_array($destinations[$resolvedName] ?? null)
            ? $destinations[$resolvedName]
            : null;

        $driverEnabled = $this->configuration->isEnabled()
            && (bool) ($driverConfig['enabled'] ?? false)
            && $entry !== null;

        $testEvents = is_array($entry['test_events'] ?? null)
            ? $entry['test_events']
            : [];

        $pixelId = isset($entry['pixel_id']) && is_scalar($entry['pixel_id'])
            ? trim((string) $entry['pixel_id'])
            : null;

        $accessToken = isset($entry['access_token']) && is_scalar($entry['access_token'])
            ? trim((string) $entry['access_token'])
            : null;

        $testEventCode = isset($testEvents['event_code']) && is_scalar($testEvents['event_code'])
            ? trim((string) $testEvents['event_code'])
            : null;

        return new DestinationConfig(
            driver: $driver,
            name: $resolvedName,
            enabled: $driverEnabled,
            pixelId: $pixelId === '' ? null : $pixelId,
            accessToken: $accessToken === '' ? null : $accessToken,
            testEventsEnabled: (bool) ($testEvents['enabled'] ?? false),
            testEventCode: $testEventCode === '' ? null : $testEventCode,
            apiVersion: isset($driverConfig['api_version']) && is_string($driverConfig['api_version'])
                ? trim($driverConfig['api_version'])
                : '',
            baseUrl: isset($driverConfig['base_url']) && is_string($driverConfig['base_url'])
                ? rtrim(trim($driverConfig['base_url']), '/')
                : '',
            autoPageView: (bool) ($driverConfig['auto_page_view'] ?? false),
            timeout: max(1, $http['timeout']),
            connectTimeout: max(1, $http['connect_timeout']),
        );
    }

    /**
     * Returns all configured destination names for the given driver.
     *
     * @return list<string>
     */
    public function availableDestinations(Driver $driver): array
    {
        $driverConfig = $this->configuration->rawDriverConfig($driver);
        $destinations = $driverConfig['destinations'] ?? null;

        if (! is_array($destinations)) {
            return [];
        }

        return array_map('strval', array_keys($destinations));
    }
}

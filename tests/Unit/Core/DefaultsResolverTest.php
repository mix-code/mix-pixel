<?php

use MixCode\MixPixel\Core\Contracts\ConfigurationSource;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Core\Exceptions\InvalidConfigurationException;
use MixCode\MixPixel\Core\Tracking\DefaultsResolver;
use MixCode\MixPixel\Core\Tracking\DestinationResolver;

function makeConfigSource(array $defaults = [], array $drivers = [], bool $enabled = true): ConfigurationSource
{
    return new class($defaults, $drivers, $enabled) implements ConfigurationSource
    {
        public function __construct(
            private readonly array $defaults,
            private readonly array $drivers,
            private readonly bool $enabled,
        ) {}

        public function isEnabled(): bool
        {
            return $this->enabled;
        }

        public function rawDefaults(): array
        {
            return $this->defaults;
        }

        public function rawDriverConfig(Driver $driver): array
        {
            return $this->drivers[$driver->value] ?? [];
        }

        public function isQueueEnabled(): bool
        {
            return false;
        }

        public function missingSessionBehavior(): string
        {
            return 'skip';
        }

        public function httpConfig(): array
        {
            return ['timeout' => 10, 'connect_timeout' => 5];
        }

        public function isAutoPageViewEnabled(): bool
        {
            return true;
        }

        public function autoPageViewDeliveryMethods(): array
        {
            return [DeliveryMethod::Browser, DeliveryMethod::Server];
        }
    };
}

describe('DefaultsResolver', function () {
    it('resolves string values and deduplicates deterministically', function () {
        $resolver = new DefaultsResolver(makeConfigSource([
            'drivers' => ['tiktok', 'facebook', 'tiktok'],
            'delivery' => ['server', 'browser', 'server'],
            'source' => 'app',
            'currency' => ' egp ',
        ]));

        $resolved = $resolver->resolve();

        expect($resolved->drivers)->toBe([Driver::TikTok, Driver::Facebook])
            ->and($resolved->deliveryMethods)->toBe([DeliveryMethod::Server, DeliveryMethod::Browser])
            ->and($resolved->source)->toBe(EventSource::App)
            ->and($resolved->currency)->toBe('EGP');
    });

    it('accepts enum instances and falls back safely when keys are omitted', function () {
        $fromEnums = (new DefaultsResolver(makeConfigSource([
            'drivers' => [Driver::Facebook],
            'delivery' => [DeliveryMethod::Server],
            'source' => EventSource::Email,
        ])))->resolve();

        expect($fromEnums->drivers)->toBe([Driver::Facebook])
            ->and($fromEnums->deliveryMethods)->toBe([DeliveryMethod::Server])
            ->and($fromEnums->source)->toBe(EventSource::Email)
            ->and($fromEnums->currency)->toBeNull();

        $fallback = (new DefaultsResolver(makeConfigSource([])))->resolve();

        expect($fallback->drivers)->toBe([Driver::Facebook, Driver::TikTok])
            ->and($fallback->deliveryMethods)->toBe([DeliveryMethod::Browser, DeliveryMethod::Server])
            ->and($fallback->source)->toBe(EventSource::Website);
    });

    it('throws InvalidConfigurationException for invalid config values', function (array $defaults) {
        $resolver = new DefaultsResolver(makeConfigSource($defaults));

        expect(fn () => $resolver->resolve())->toThrow(InvalidConfigurationException::class);
    })->with([
        'unknown driver' => [['drivers' => ['snapchat']]],
        'non-array drivers' => [['drivers' => 'facebook']],
        'unknown delivery' => [['delivery' => ['sms']]],
        'unknown source' => [['source' => 'carrier_pigeon']],
        'non-string currency' => [['currency' => 123]],
    ]);
});

describe('DestinationResolver', function () {
    it('resolves default and named destinations independently', function () {
        $resolver = new DestinationResolver(makeConfigSource(drivers: [
            'facebook' => [
                'enabled' => true,
                'api_version' => 'v23.0',
                'base_url' => 'https://graph.facebook.com/',
                'default_destination' => 'primary',
                'destinations' => [
                    'primary' => [
                        'pixel_id' => '111',
                        'access_token' => 'tok-1',
                        'test_events' => ['enabled' => false, 'event_code' => null],
                    ],
                    'staging' => [
                        'pixel_id' => '222',
                        'access_token' => 'tok-2',
                        'test_events' => ['enabled' => true, 'event_code' => 'TEST99'],
                    ],
                ],
            ],
        ]));

        $primary = $resolver->resolve(Driver::Facebook);
        $staging = $resolver->resolve(Driver::Facebook, 'staging');
        $missing = $resolver->resolve(Driver::Facebook, 'nonexistent');

        expect($primary->name)->toBe('primary')
            ->and($primary->pixelId)->toBe('111')
            ->and($primary->testEventsEnabled)->toBeFalse()
            ->and($primary->baseUrl)->toBe('https://graph.facebook.com')
            ->and($staging->name)->toBe('staging')
            ->and($staging->pixelId)->toBe('222')
            ->and($staging->activeTestEventCode())->toBe('TEST99')
            ->and($missing->enabled)->toBeFalse()
            ->and($resolver->availableDestinations(Driver::Facebook))->toBe(['primary', 'staging']);
    });
});

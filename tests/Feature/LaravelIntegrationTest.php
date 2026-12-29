<?php

use MixCode\MixPixel\Core\Contracts\BrowserDriver;
use MixCode\MixPixel\Core\Contracts\ConversionTracker;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Facades\MixPixel;
use MixCode\MixPixel\Testing\FakeConversionTracker;

use function Pest\Laravel\artisan;

it('resolves MixPixel through container DI and facade', function () {
    $tracker = app(ConversionTracker::class);

    expect($tracker)->toBeInstanceOf(MixCode\MixPixel\MixPixel::class)
        ->and(MixPixel::getFacadeRoot())->toBe($tracker);
});

it('swaps the tracker when MixPixel::fake() is called', function () {
    $fake = MixPixel::fake();

    expect($fake)->toBeInstanceOf(FakeConversionTracker::class)
        ->and(app(ConversionTracker::class))->toBe($fake);

    MixPixel::track(ConversionEvent::Lead)->for(Driver::Facebook)->dispatch();

    $fake->assertTracked(ConversionEvent::Lead)
        ->assertSentToDriver(Driver::Facebook, ConversionEvent::Lead);
});

it('allows registering custom drivers through the public extension point', function () {
    $stub = new class implements BrowserDriver
    {
        public function driver(): Driver
        {
            return Driver::Facebook;
        }

        public function capabilities(): array
        {
            return [DeliveryMethod::Browser];
        }

        public function renderBaseScript(DestinationConfig $destination): string
        {
            return '<script>/* custom stub */</script>';
        }

        public function renderEventScript(ConversionPayload $payload, DestinationConfig $destination, bool $multiplePixels = false): string
        {
            return '';
        }
    };

    MixPixel::registerDriver($stub);

    expect(MixPixel::registry()->get(Driver::Facebook))->toBe($stub);
});

it('runs mix-pixel:diagnose without exposing access tokens or test event codes', function () {
    config()->set('mix-pixel.drivers.facebook', [
        'enabled' => true,
        'api_version' => 'v23.0',
        'base_url' => 'https://graph.facebook.com',
        'default_destination' => 'default',
        'destinations' => [
            'default' => [
                'pixel_id' => '1234567890',
                'access_token' => 'SUPER_SECRET_TOKEN_XYZ',
                'test_events' => [
                    'enabled' => true,
                    'event_code' => 'SECRET_TEST_CODE',
                ],
            ],
        ],
    ]);

    artisan('mix-pixel:diagnose')
        ->expectsOutputToContain('MixPixel Diagnostics')
        ->expectsOutputToContain('Configured (Browser + Server)')
        ->expectsOutputToContain('ON (disable before production)')
        ->doesntExpectOutputToContain('SUPER_SECRET_TOKEN_XYZ')
        ->doesntExpectOutputToContain('SECRET_TEST_CODE')
        ->assertSuccessful();
});

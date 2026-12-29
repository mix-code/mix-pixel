<?php

use Illuminate\Support\Facades\Blade;
use MixCode\MixPixel\Core\Contracts\BrowserDriver;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Support\SafeJsonEncoder;
use MixCode\MixPixel\Facades\MixPixel;

it('deduplicates base scripts across multiple events and consumes rendered events once', function () {
    config()->set('mix-pixel.auto_page_view.enabled', false);
    config()->set('mix-pixel.drivers.facebook', [
        'enabled' => true,
        'default_destination' => 'default',
        'destinations' => [
            'default' => ['pixel_id' => 'FB-DUP-1'],
            'alias' => ['pixel_id' => 'FB-DUP-1'],
        ],
    ]);
    config()->set('mix-pixel.drivers.tiktok.enabled', false);

    MixPixel::registerDriver(new class implements BrowserDriver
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
            return '<script data-base="fb" data-pixel="'.$destination->pixelId.'"></script>';
        }

        public function renderEventScript(ConversionPayload $payload, DestinationConfig $destination, bool $multiplePixels = false): string
        {
            return '<script>window.evt='.SafeJsonEncoder::encode([
                'id' => $payload->eventId,
                'search' => $payload->searchTerm,
            ]).';</script>';
        }
    });

    MixPixel::track(ConversionEvent::Search)->eventId('s1')->searchTerm('</script><script>alert(1)</script>')->for(Driver::Facebook)->toBrowser()->dispatch();
    MixPixel::track(ConversionEvent::ViewContent)->eventId('s2')->for(Driver::Facebook)->toBrowser()->dispatch();

    $scripts = Blade::render('<x-mix-pixel::scripts />');
    $events = Blade::render('<x-mix-pixel::events />');
    $eventsSecond = Blade::render('<x-mix-pixel::events />');

    expect(substr_count($scripts, 'data-pixel="FB-DUP-1"'))->toBe(1)
        ->and($events)->toContain('"id":"s1"')
        ->and($events)->toContain('"id":"s2"')
        ->and($events)->not->toContain('</script><script>alert(1)</script>')
        ->and($events)->toContain('\u003C\/script\u003E')
        ->and(trim($eventsSecond))->toBe('');
});

it('renders nothing when package is globally disabled', function () {
    config()->set('mix-pixel.enabled', false);
    config()->set('mix-pixel.drivers.facebook', [
        'enabled' => true,
        'default_destination' => 'default',
        'destinations' => ['default' => ['pixel_id' => 'FB-1']],
    ]);

    MixPixel::registerDriver(new class implements BrowserDriver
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
            return '<script>should-not-render</script>';
        }

        public function renderEventScript(ConversionPayload $payload, DestinationConfig $destination, bool $multiplePixels = false): string
        {
            return '<script>should-not-render</script>';
        }
    });

    MixPixel::track(ConversionEvent::PageView)->for(Driver::Facebook)->toBrowser()->dispatch();

    expect(trim(Blade::render('<x-mix-pixel::scripts /><x-mix-pixel::events />')))->toBe('');
});

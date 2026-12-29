<?php

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Drivers\Facebook\Browser\FacebookBrowserRenderer;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookCustomDataMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookEventMapper;

describe('FacebookBrowserRenderer', function () {
    it('renders base pixel script with init only and no un-deduplicated PageView', function () {
        $renderer = new FacebookBrowserRenderer(new FacebookEventMapper, new FacebookCustomDataMapper);
        $withoutPageView = new DestinationConfig(Driver::Facebook, 'default', true, pixelId: '123456', autoPageView: false);
        $withPageView = new DestinationConfig(Driver::Facebook, 'default', true, pixelId: '123456', autoPageView: true);

        $htmlOff = $renderer->renderBaseScript($withoutPageView);
        $htmlOn = $renderer->renderBaseScript($withPageView);

        expect($htmlOff)->toContain('fbevents.js')
            ->and($htmlOff)->toContain('fbq(\'init\', "123456");')
            ->and($htmlOff)->not->toContain("fbq('track', 'PageView')")
            ->and($htmlOn)->toContain('fbq(\'init\', "123456");')
            ->and($htmlOn)->not->toContain("fbq('track', 'PageView')");
    });

    it('uses track/trackCustom for single pixel, trackSingle/trackSingleCustom for multiple, and escapes XSS', function () {
        $renderer = new FacebookBrowserRenderer(new FacebookEventMapper, new FacebookCustomDataMapper);
        $destination = new DestinationConfig(Driver::Facebook, 'default', true, pixelId: '999888');

        $standard = new ConversionPayload(
            event: ConversionEvent::Search,
            eventId: 'evt-fb-s',
            occurredAt: new DateTimeImmutable,
            source: EventSource::Website,
            searchTerm: '</script><script>alert(1)</script>',
        );
        $custom = new ConversionPayload(
            event: CustomEvent::make('DemoBooked'),
            eventId: 'evt-fb-c',
            occurredAt: new DateTimeImmutable,
            source: EventSource::Website,
        );

        $singleStd = $renderer->renderEventScript($standard, $destination, false);
        $multiStd = $renderer->renderEventScript($standard, $destination, true);
        $singleCustom = $renderer->renderEventScript($custom, $destination, false);
        $multiCustom = $renderer->renderEventScript($custom, $destination, true);

        expect($singleStd)->toContain("fbq('track',\"Search\"")
            ->and($singleStd)->toContain('"eventID":"evt-fb-s"')
            ->and($singleStd)->not->toContain('</script><script>alert(1)</script>')
            ->and($singleStd)->toContain('\u003C\/script\u003E')
            ->and($multiStd)->toContain("fbq('trackSingle',\"999888\",\"Search\"")
            ->and($singleCustom)->toContain("fbq('trackCustom',\"DemoBooked\"")
            ->and($multiCustom)->toContain("fbq('trackSingleCustom',\"999888\",\"DemoBooked\"");
    });
});

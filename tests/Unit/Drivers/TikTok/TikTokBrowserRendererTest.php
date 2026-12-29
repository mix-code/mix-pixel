<?php

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Drivers\TikTok\Browser\TikTokBrowserRenderer;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokEventMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokPropertiesMapper;

describe('TikTokBrowserRenderer', function () {
    it('renders base script with loader guard and optional auto page view', function () {
        $renderer = new TikTokBrowserRenderer(new TikTokEventMapper, new TikTokPropertiesMapper);
        $destination = new DestinationConfig(Driver::TikTok, 'default', true, pixelId: 'TT-PIXEL-1', autoPageView: true);
        $noAuto = new DestinationConfig(Driver::TikTok, 'default', true, pixelId: 'TT-PIXEL-1', autoPageView: false);

        expect($renderer->renderBaseScript($destination))
            ->toContain('__mixPixelTikTokLoaded')
            ->toContain('analytics.tiktok.com')
            ->toContain('w[t].load("TT-PIXEL-1");')
            ->toContain('ttq.instance("TT-PIXEL-1").page();')
            ->and($renderer->renderBaseScript($noAuto))
            ->not->toContain('.page();');
    });

    it('renders instance track call with event_id and escapes XSS safely', function () {
        $renderer = new TikTokBrowserRenderer(new TikTokEventMapper, new TikTokPropertiesMapper);
        $destination = new DestinationConfig(Driver::TikTok, 'default', true, pixelId: 'TT-PIXEL-1');

        $payload = new ConversionPayload(
            event: ConversionEvent::Purchase,
            eventId: 'evt-tt-9',
            occurredAt: new DateTimeImmutable,
            source: EventSource::Website,
            value: 45.0,
            currency: 'USD',
            searchTerm: '</script><script>evil()</script>',
        );

        $html = $renderer->renderEventScript($payload, $destination);

        expect($html)->toContain('ttq.instance("TT-PIXEL-1").track("CompletePayment"')
            ->and($html)->toContain('"event_id":"evt-tt-9"')
            ->and($html)->not->toContain('</script><script>evil()</script>')
            ->and($html)->toContain('\u003C\/script\u003E');
    });
});

<?php

namespace MixCode\MixPixel\Drivers\TikTok\Browser;

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Support\SafeJsonEncoder;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokEventMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokPropertiesMapper;

final class TikTokBrowserRenderer
{
    public function __construct(
        private readonly TikTokEventMapper $eventMapper,
        private readonly TikTokPropertiesMapper $propertiesMapper,
    ) {}

    public function renderBaseScript(DestinationConfig $destination): string
    {
        if (! $destination->isConfiguredForBrowser() || $destination->pixelId === null) {
            return '';
        }

        $pixelId = SafeJsonEncoder::encode($destination->pixelId);
        $autoPage = $destination->autoPageView
            ? "\nttq.instance({$pixelId}).page();"
            : '';

        return <<<HTML
<script>
!function (w, d, t) {
  if (!w.__mixPixelTikTokLoaded) {
    w.__mixPixelTikTokLoaded = true;
    w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];
    ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"];
    ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};
    for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);
    ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};
    ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};
  }
  w[t].load({$pixelId});{$autoPage}
}(window, document, 'ttq');
</script>
HTML;
    }

    public function renderEventScript(
        ConversionPayload $payload,
        DestinationConfig $destination,
        bool $multiplePixels = false,
    ): string {
        if (! $destination->isConfiguredForBrowser() || $destination->pixelId === null) {
            return '';
        }

        $pixelId = SafeJsonEncoder::encode($destination->pixelId);
        $eventName = SafeJsonEncoder::encode($this->eventMapper->map($payload->event));
        $properties = SafeJsonEncoder::encode((object) $this->propertiesMapper->map($payload));
        $options = SafeJsonEncoder::encode(['event_id' => $payload->eventId]);

        return "<script>if(typeof ttq==='object'&&typeof ttq.instance==='function'){ttq.instance({$pixelId}).track({$eventName},{$properties},{$options});}</script>";
    }
}

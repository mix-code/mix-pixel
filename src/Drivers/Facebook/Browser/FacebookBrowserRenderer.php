<?php

namespace MixCode\MixPixel\Drivers\Facebook\Browser;

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Support\SafeJsonEncoder;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookCustomDataMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookEventMapper;

final class FacebookBrowserRenderer
{
    public function __construct(
        private readonly FacebookEventMapper $eventMapper,
        private readonly FacebookCustomDataMapper $customDataMapper,
    ) {}

    public function renderBaseScript(DestinationConfig $destination): string
    {
        if (! $destination->isConfiguredForBrowser() || $destination->pixelId === null) {
            return '';
        }

        $pixelId = SafeJsonEncoder::encode($destination->pixelId);
        $autoPageView = $destination->autoPageView
            ? "\nfbq('track', 'PageView');"
            : '';

        return <<<HTML
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', {$pixelId});{$autoPageView}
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

        $eventName = SafeJsonEncoder::encode($this->eventMapper->map($payload->event));
        $customData = SafeJsonEncoder::encode((object) $this->customDataMapper->map($payload));
        $options = SafeJsonEncoder::encode(['eventID' => $payload->eventId]);
        $isCustom = $this->eventMapper->isCustom($payload->event);

        if ($multiplePixels) {
            $command = $isCustom ? 'trackSingleCustom' : 'trackSingle';
            $pixelId = SafeJsonEncoder::encode($destination->pixelId);

            return "<script>if(typeof fbq==='function'){fbq('{$command}',{$pixelId},{$eventName},{$customData},{$options});}</script>";
        }

        $command = $isCustom ? 'trackCustom' : 'track';

        return "<script>if(typeof fbq==='function'){fbq('{$command}',{$eventName},{$customData},{$options});}</script>";
    }
}

<?php

namespace MixCode\MixPixel\Drivers\Facebook;

use MixCode\MixPixel\Core\Contracts\BrowserDriver;
use MixCode\MixPixel\Core\Contracts\ServerDriver;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Drivers\Facebook\Browser\FacebookBrowserRenderer;
use MixCode\MixPixel\Drivers\Facebook\Server\FacebookConversionsApiClient;

final class FacebookDriver implements BrowserDriver, ServerDriver
{
    public function __construct(
        private readonly FacebookBrowserRenderer $browserRenderer,
        private readonly FacebookConversionsApiClient $serverClient,
    ) {}

    public function driver(): Driver
    {
        return Driver::Facebook;
    }

    /**
     * @return list<DeliveryMethod>
     */
    public function capabilities(): array
    {
        return [DeliveryMethod::Browser, DeliveryMethod::Server];
    }

    public function renderBaseScript(DestinationConfig $destination): string
    {
        return $this->browserRenderer->renderBaseScript($destination);
    }

    public function renderEventScript(
        ConversionPayload $payload,
        DestinationConfig $destination,
        bool $multiplePixels = false,
    ): string {
        return $this->browserRenderer->renderEventScript($payload, $destination, $multiplePixels);
    }

    public function send(ConversionPayload $payload, DestinationConfig $destination): DeliveryResult
    {
        return $this->serverClient->send($payload, $destination);
    }
}

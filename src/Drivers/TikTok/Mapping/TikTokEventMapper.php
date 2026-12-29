<?php

namespace MixCode\MixPixel\Drivers\TikTok\Mapping;

use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Enums\ConversionEvent;

final class TikTokEventMapper
{
    public function map(ConversionEvent|CustomEvent $event): string
    {
        if ($event instanceof CustomEvent) {
            return $event->name;
        }

        return match ($event) {
            ConversionEvent::PageView => 'PageView',
            ConversionEvent::ViewContent => 'ViewContent',
            ConversionEvent::Search => 'Search',
            ConversionEvent::Lead => 'SubmitForm',
            ConversionEvent::CompleteRegistration => 'CompleteRegistration',
            ConversionEvent::AddToCart => 'AddToCart',
            ConversionEvent::InitiateCheckout => 'InitiateCheckout',
            ConversionEvent::Purchase => 'CompletePayment',
        };
    }
}

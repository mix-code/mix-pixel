<?php

namespace MixCode\MixPixel\Drivers\Facebook\Mapping;

use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Enums\ConversionEvent;

final class FacebookEventMapper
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
            ConversionEvent::Lead => 'Lead',
            ConversionEvent::CompleteRegistration => 'CompleteRegistration',
            ConversionEvent::AddToCart => 'AddToCart',
            ConversionEvent::InitiateCheckout => 'InitiateCheckout',
            ConversionEvent::Purchase => 'Purchase',
        };
    }

    public function isCustom(ConversionEvent|CustomEvent $event): bool
    {
        return $event instanceof CustomEvent;
    }
}

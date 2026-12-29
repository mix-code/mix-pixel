<?php

namespace MixCode\MixPixel\Drivers\Facebook\Mapping;

use MixCode\MixPixel\Core\Enums\EventSource;

final class FacebookActionSourceMapper
{
    public function map(EventSource $source): string
    {
        return match ($source) {
            EventSource::Website => 'website',
            EventSource::App => 'app',
            EventSource::Email => 'email',
            EventSource::PhoneCall => 'phone_call',
            EventSource::Chat => 'chat',
            EventSource::PhysicalStore => 'physical_store',
            EventSource::SystemGenerated => 'system_generated',
            EventSource::BusinessMessaging => 'business_messaging',
            EventSource::Other => 'other',
        };
    }
}

<?php

namespace MixCode\MixPixel\Drivers\TikTok\Mapping;

use MixCode\MixPixel\Core\Enums\EventSource;

final class TikTokEventSourceMapper
{
    public function map(EventSource $source): ?string
    {
        return match ($source) {
            EventSource::Website => 'web',
            EventSource::App => 'app',
            EventSource::PhysicalStore, EventSource::PhoneCall => 'offline',
            EventSource::Email, EventSource::Chat, EventSource::BusinessMessaging, EventSource::SystemGenerated => 'crm',
            EventSource::Other => null,
        };
    }
}

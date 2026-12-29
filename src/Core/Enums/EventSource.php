<?php

namespace MixCode\MixPixel\Core\Enums;

enum EventSource: string
{
    case Website = 'website';
    case App = 'app';
    case Email = 'email';
    case PhoneCall = 'phone_call';
    case Chat = 'chat';
    case PhysicalStore = 'physical_store';
    case SystemGenerated = 'system_generated';
    case BusinessMessaging = 'business_messaging';
    case Other = 'other';
}

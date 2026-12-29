<?php

use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;

return [
    /*
    |--------------------------------------------------------------------------
    | Global Package Switch
    |--------------------------------------------------------------------------
    |
    | When disabled, tracking operations return skipped outcomes without
    | injecting browser scripts or sending server-side requests.
    |
    */
    'enabled' => (bool) env('MIX_PIXEL_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Centralized Defaults
    |--------------------------------------------------------------------------
    |
    | Stored as backed string values so `php artisan config:cache` remains safe.
    | These are resolved into typed enums at the package boundary.
    |
    */
    'defaults' => [
        'drivers' => [
            Driver::Facebook->value,
            Driver::TikTok->value,
        ],

        'delivery' => [
            DeliveryMethod::Browser->value,
            DeliveryMethod::Server->value,
        ],

        'source' => EventSource::Website->value,

        'currency' => env('MIX_PIXEL_DEFAULT_CURRENCY', 'USD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Automatic PageView (Opt-Out)
    |--------------------------------------------------------------------------
    |
    | Dispatched once per rendered HTML response via <x-mix-pixel::events />
    | using a shared event_id across Browser and Server for deduplication.
    | Set `enabled` to false, toggle per driver, or call
    | MixPixel::withoutAutoPageView() to opt out.
    |
    */
    'auto_page_view' => [
        'enabled' => (bool) env('MIX_PIXEL_AUTO_PAGE_VIEW', true),
        'delivery' => [
            DeliveryMethod::Browser->value,
            DeliveryMethod::Server->value,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authenticated User & Request Context Enrichment
    |--------------------------------------------------------------------------
    |
    | Automatically fills missing `email` (hashed as em/email) and `externalId`
    | (hashed as external_id) from the authenticated Laravel user, plus request
    | context (IP, user agent, _fbp, _fbc, _ttp, ttclid). Explicit CustomerData
    | fields always take precedence.
    |
    */
    'identity' => [
        'auto_resolve_authenticated_user' => (bool) env('MIX_PIXEL_AUTO_IDENTIFY_USER', true),
        'auto_resolve_request_context' => (bool) env('MIX_PIXEL_AUTO_REQUEST_CONTEXT', true),
        'guard' => env('MIX_PIXEL_AUTH_GUARD'),
        'email_attribute' => 'email',
    ],

    /*
    |--------------------------------------------------------------------------
    | Deferred Browser Events (Session Flash)
    |--------------------------------------------------------------------------
    |
    | Short-lived session handoff across redirects. Session flash is not
    | durable server delivery. Set `missing_session` to 'skip' or 'throw'.
    |
    */
    'deferred' => [
        'session_key' => 'mix_pixel.deferred_events',
        'max_events' => 50,
        'missing_session' => env('MIX_PIXEL_MISSING_SESSION', 'skip'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Server Delivery Queue
    |--------------------------------------------------------------------------
    |
    | Server-side delivery runs synchronously by default. Enable queuing
    | globally here or opt in per event with ->queued() / ->sync().
    |
    */
    'queue' => [
        'enabled' => (bool) env('MIX_PIXEL_QUEUE_ENABLED', false),
        'connection' => env('MIX_PIXEL_QUEUE_CONNECTION'),
        'queue' => env('MIX_PIXEL_QUEUE_NAME', 'default'),
        'tries' => 3,
        'backoff' => [10, 60, 300],
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Client Timeouts (Seconds)
    |--------------------------------------------------------------------------
    */
    'http' => [
        'timeout' => (int) env('MIX_PIXEL_HTTP_TIMEOUT', 10),
        'connect_timeout' => (int) env('MIX_PIXEL_HTTP_CONNECT_TIMEOUT', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    */
    'drivers' => [
        Driver::Facebook->value => [
            'enabled' => (bool) env('MIX_PIXEL_FACEBOOK_ENABLED', false),
            'api_version' => env('MIX_PIXEL_FACEBOOK_API_VERSION', 'v23.0'),
            'base_url' => env('MIX_PIXEL_FACEBOOK_BASE_URL', 'https://graph.facebook.com'),
            'auto_page_view' => (bool) env('MIX_PIXEL_FACEBOOK_AUTO_PAGE_VIEW', true),
            'default_destination' => 'default',
            'destinations' => [
                'default' => [
                    'pixel_id' => env('MIX_PIXEL_FACEBOOK_PIXEL_ID'),
                    'access_token' => env('MIX_PIXEL_FACEBOOK_ACCESS_TOKEN'),
                    'test_events' => [
                        'enabled' => (bool) env('MIX_PIXEL_FACEBOOK_TEST_EVENTS_ENABLED', false),
                        'event_code' => env('MIX_PIXEL_FACEBOOK_TEST_EVENT_CODE'),
                    ],
                ],
            ],
        ],

        Driver::TikTok->value => [
            'enabled' => (bool) env('MIX_PIXEL_TIKTOK_ENABLED', false),
            'api_version' => env('MIX_PIXEL_TIKTOK_API_VERSION', 'v1.3'),
            'base_url' => env('MIX_PIXEL_TIKTOK_BASE_URL', 'https://business-api.tiktok.com/open_api'),
            'auto_page_view' => (bool) env('MIX_PIXEL_TIKTOK_AUTO_PAGE_VIEW', true),
            'default_destination' => 'default',
            'destinations' => [
                'default' => [
                    'pixel_id' => env('MIX_PIXEL_TIKTOK_PIXEL_ID'),
                    'access_token' => env('MIX_PIXEL_TIKTOK_ACCESS_TOKEN'),
                    'test_events' => [
                        'enabled' => (bool) env('MIX_PIXEL_TIKTOK_TEST_EVENTS_ENABLED', false),
                        'event_code' => env('MIX_PIXEL_TIKTOK_TEST_EVENT_CODE'),
                    ],
                ],
            ],
        ],
    ],
];

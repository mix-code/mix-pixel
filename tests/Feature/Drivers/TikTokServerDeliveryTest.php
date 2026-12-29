<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Facades\MixPixel;

beforeEach(function () {
    config()->set('mix-pixel.drivers.facebook.enabled', false);
    config()->set('mix-pixel.drivers.tiktok', [
        'enabled' => true,
        'api_version' => 'v1.3',
        'base_url' => 'https://business-api.tiktok.com/open_api',
        'default_destination' => 'prod',
        'destinations' => [
            'prod' => [
                'pixel_id' => 'TT-PROD-1',
                'access_token' => 'tt-secret-prod-token',
                'test_events' => ['enabled' => false, 'event_code' => 'IGNORED'],
            ],
            'staging' => [
                'pixel_id' => 'TT-STAGING-2',
                'access_token' => 'tt-secret-staging-token',
                'test_events' => ['enabled' => true, 'event_code' => 'TT_TEST_1'],
            ],
            'invalid_test' => [
                'pixel_id' => 'TT-BAD-3',
                'access_token' => 'tt-secret-bad-token',
                'test_events' => ['enabled' => true, 'event_code' => ''],
            ],
        ],
    ]);
});

it('sends TikTok Events API v1.3 payload with Access-Token header and accepts code === 0', function () {
    Http::fake([
        'https://business-api.tiktok.com/open_api/v1.3/event/track/' => Http::response([
            'code' => 0,
            'message' => 'OK',
            'request_id' => 'req-123',
        ], 200),
    ]);

    $report = MixPixel::track(ConversionEvent::Purchase, value: 300.0, currency: 'USD')
        ->eventId('ord-tt-1')
        ->for(Driver::TikTok)
        ->source(EventSource::Website)
        ->sourceUrl('https://example.com/done')
        ->referrer('https://example.com/checkout')
        ->customer(new CustomerData(email: 'buyer@example.com', ttp: 'ttp_1', ttclid: 'ttclid_1'))
        ->toServer()
        ->dispatch();

    $result = $report->all()[0];

    expect($result->status)->toBe(DeliveryStatus::Delivered)
        ->and($result->httpStatus)->toBe(200)
        ->and($result->eventId)->toBe('ord-tt-1');

    Http::assertSent(function (Request $request): bool {
        $data = $request->data();

        return $request->url() === 'https://business-api.tiktok.com/open_api/v1.3/event/track/'
            && $request->hasHeader('Access-Token', 'tt-secret-prod-token')
            && $data['event_source'] === 'web'
            && $data['event_source_id'] === 'TT-PROD-1'
            && ! array_key_exists('test_event_code', $data)
            && $data['data'][0]['event'] === 'CompletePayment'
            && $data['data'][0]['event_id'] === 'ord-tt-1'
            && $data['data'][0]['page'] === [
                'url' => 'https://example.com/done',
                'referrer' => 'https://example.com/checkout',
            ]
            && $data['data'][0]['user']['email'] === hash('sha256', 'buyer@example.com')
            && $data['data'][0]['user']['ttp'] === 'ttp_1'
            && $data['data'][0]['user']['ttclid'] === 'ttclid_1';
    });
});

it('returns Unsupported without HTTP call for EventSource::Other', function () {
    Http::fake();

    $report = MixPixel::track(ConversionEvent::Lead)
        ->for(Driver::TikTok)
        ->source(EventSource::Other)
        ->toServer()
        ->dispatch();

    expect($report->all()[0]->status)->toBe(DeliveryStatus::Unsupported)
        ->and($report->all()[0]->errorCode)->toBe('unsupported_event_source');

    Http::assertNothingSent();
});

it('treats HTTP 200 with non-zero TikTok code as Failed and classifies transient codes', function (int $httpStatus, int $apiCode, bool $expectedTransient) {
    Http::fake([
        'https://business-api.tiktok.com/open_api/v1.3/event/track/' => Http::response([
            'code' => $apiCode,
            'message' => 'Failed for tt-secret-prod-token',
        ], $httpStatus),
    ]);

    $report = MixPixel::track(ConversionEvent::Lead)->for(Driver::TikTok)->toServer()->dispatch();
    $result = $report->all()[0];

    expect($result->status)->toBe(DeliveryStatus::Failed)
        ->and($result->errorCode)->toBe((string) $apiCode)
        ->and($result->isTransient)->toBe($expectedTransient)
        ->and($result->message)->not->toContain('tt-secret-prod-token')
        ->and($result->message)->toContain('[redacted]');
})->with([
    '200 bad params' => [200, 40002, false],
    '200 rate limit' => [200, 40100, true],
    '200 internal error' => [200, 50000, true],
    '401 unauthorized' => [401, 40105, false],
    '429 rate limit' => [429, 40100, true],
    '500 server error' => [500, 50000, true],
]);

it('isolates test_event_code per destination and blocks invalid enabled test config', function () {
    Http::fake([
        'https://business-api.tiktok.com/open_api/v1.3/event/track/' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    MixPixel::track(ConversionEvent::Lead)->for(Driver::TikTok)->destination(Driver::TikTok, 'staging')->toServer()->dispatch();
    MixPixel::track(ConversionEvent::Lead)->for(Driver::TikTok)->destination(Driver::TikTok, 'prod')->toServer()->dispatch();

    $invalid = MixPixel::track(ConversionEvent::Lead)->for(Driver::TikTok)->destination(Driver::TikTok, 'invalid_test')->toServer()->dispatch();

    expect($invalid->all()[0]->status)->toBe(DeliveryStatus::InvalidConfiguration);

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $r): bool => ($r->data()['event_source_id'] ?? null) === 'TT-STAGING-2' && ($r->data()['test_event_code'] ?? null) === 'TT_TEST_1');
    Http::assertSent(fn (Request $r): bool => ($r->data()['event_source_id'] ?? null) === 'TT-PROD-1' && ! array_key_exists('test_event_code', $r->data()));
});

it('treats connection timeouts as transient failures', function () {
    Http::fake(function () {
        throw new ConnectionException('Timed out');
    });

    $report = MixPixel::track(ConversionEvent::Lead)->for(Driver::TikTok)->toServer()->dispatch();

    expect($report->all()[0]->status)->toBe(DeliveryStatus::Failed)
        ->and($report->all()[0]->isTransient)->toBeTrue()
        ->and($report->all()[0]->errorCode)->toBe('connection_error');
});

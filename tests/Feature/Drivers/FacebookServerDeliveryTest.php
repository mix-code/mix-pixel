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
    config()->set('mix-pixel.drivers.tiktok.enabled', false);
    config()->set('mix-pixel.drivers.facebook', [
        'enabled' => true,
        'api_version' => 'v23.0',
        'base_url' => 'https://graph.facebook.com',
        'default_destination' => 'prod',
        'destinations' => [
            'prod' => [
                'pixel_id' => '111222333',
                'access_token' => 'fb-secret-prod-token',
                'test_events' => [
                    'enabled' => false,
                    'event_code' => 'PROD_IGNORED',
                ],
            ],
            'staging' => [
                'pixel_id' => '444555666',
                'access_token' => 'fb-secret-staging-token',
                'test_events' => [
                    'enabled' => true,
                    'event_code' => 'TEST_CODE_99',
                ],
            ],
            'invalid_test' => [
                'pixel_id' => '777888999',
                'access_token' => 'fb-secret-invalid-token',
                'test_events' => [
                    'enabled' => true,
                    'event_code' => '',
                ],
            ],
        ],
    ]);
});

it('sends Conversions API payload with Bearer header, omits test_event_code when disabled, and never leaks token in URL', function () {
    Http::fake([
        'https://graph.facebook.com/v23.0/111222333/events' => Http::response(['events_received' => 1], 200),
    ]);

    $report = MixPixel::track(ConversionEvent::Purchase, value: 1200.0, currency: 'EGP')
        ->eventId('ord-1001')
        ->for(Driver::Facebook)
        ->source(EventSource::Website)
        ->sourceUrl('https://example.com/checkout/success')
        ->customer(new CustomerData(email: 'buyer@example.com', fbp: 'fb.1.123.456'))
        ->toServer()
        ->dispatch();

    $result = $report->all()[0];

    expect($result->status)->toBe(DeliveryStatus::Delivered)
        ->and($result->httpStatus)->toBe(200)
        ->and($result->eventId)->toBe('ord-1001');

    Http::assertSent(function (Request $request): bool {
        $data = $request->data();

        return $request->url() === 'https://graph.facebook.com/v23.0/111222333/events'
            && ! str_contains($request->url(), 'access_token')
            && $request->hasHeader('Authorization', 'Bearer fb-secret-prod-token')
            && ! array_key_exists('test_event_code', $data)
            && $data['data'][0]['event_name'] === 'Purchase'
            && $data['data'][0]['event_id'] === 'ord-1001'
            && $data['data'][0]['action_source'] === 'website'
            && $data['data'][0]['event_source_url'] === 'https://example.com/checkout/success'
            && $data['data'][0]['user_data']['em'] === [hash('sha256', 'buyer@example.com')]
            && $data['data'][0]['user_data']['fbp'] === 'fb.1.123.456'
            && $data['data'][0]['custom_data']['value'] === 1200.0
            && $data['data'][0]['custom_data']['currency'] === 'EGP';
    });
});

it('includes test_event_code only on destinations where Test Events is enabled', function () {
    Http::fake([
        'https://graph.facebook.com/v23.0/*/events' => Http::response(['events_received' => 1], 200),
    ]);

    MixPixel::track(ConversionEvent::Lead)
        ->eventId('evt-staging')
        ->for(Driver::Facebook)
        ->destination(Driver::Facebook, 'staging')
        ->toServer()
        ->dispatch();

    MixPixel::track(ConversionEvent::Lead)
        ->eventId('evt-prod')
        ->for(Driver::Facebook)
        ->destination(Driver::Facebook, 'prod')
        ->toServer()
        ->dispatch();

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), '444555666') && ($r->data()['test_event_code'] ?? null) === 'TEST_CODE_99');
    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), '111222333') && ! array_key_exists('test_event_code', $r->data()));
});

it('returns InvalidConfiguration without calling HTTP when Test Events is enabled without a valid code', function () {
    Http::fake();

    $report = MixPixel::track(ConversionEvent::Lead)
        ->for(Driver::Facebook)
        ->destination(Driver::Facebook, 'invalid_test')
        ->toServer()
        ->dispatch();

    expect($report->all()[0]->status)->toBe(DeliveryStatus::InvalidConfiguration)
        ->and($report->all()[0]->errorCode)->toBe('missing_test_event_code');

    Http::assertNothingSent();
});

it('classifies HTTP 400, 401, 429, 500, and connection timeouts accurately and redacts token', function (int $status, bool $expectedTransient) {
    Http::fake([
        'https://graph.facebook.com/v23.0/111222333/events' => Http::response([
            'error' => ['code' => 190, 'message' => 'Bad token fb-secret-prod-token'],
        ], $status),
    ]);

    $report = MixPixel::track(ConversionEvent::Lead)->for(Driver::Facebook)->toServer()->dispatch();
    $result = $report->all()[0];

    expect($result->status)->toBe(DeliveryStatus::Failed)
        ->and($result->isTransient)->toBe($expectedTransient)
        ->and($result->httpStatus)->toBe($status)
        ->and($result->errorCode)->toBe('190')
        ->and($result->message)->not->toContain('fb-secret-prod-token')
        ->and($result->message)->toContain('[redacted]');
})->with([
    '400 permanent' => [400, false],
    '401 permanent' => [401, false],
    '429 transient' => [429, true],
    '500 transient' => [500, true],
]);

it('treats connection timeouts as transient failures', function () {
    Http::fake(function () {
        throw new ConnectionException('Connection timed out');
    });

    $report = MixPixel::track(ConversionEvent::Lead)->for(Driver::Facebook)->toServer()->dispatch();
    $result = $report->all()[0];

    expect($result->status)->toBe(DeliveryStatus::Failed)
        ->and($result->isTransient)->toBeTrue()
        ->and($result->errorCode)->toBe('connection_error');
});

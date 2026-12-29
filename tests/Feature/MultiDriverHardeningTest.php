<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Facades\MixPixel;
use MixCode\MixPixel\Laravel\Jobs\SendServerConversionJob;

use function Pest\Laravel\artisan;
use function Pest\Laravel\followingRedirects;
use function Pest\Laravel\get;

beforeEach(function () {
    config()->set('mix-pixel.enabled', true);
    config()->set('mix-pixel.auto_page_view.enabled', false);
    config()->set('mix-pixel.defaults', [
        'drivers' => [Driver::Facebook->value, Driver::TikTok->value],
        'delivery' => [DeliveryMethod::Browser->value, DeliveryMethod::Server->value],
        'source' => EventSource::Website->value,
        'currency' => 'EGP',
    ]);
    config()->set('mix-pixel.drivers.facebook', [
        'enabled' => true,
        'api_version' => 'v23.0',
        'base_url' => 'https://graph.facebook.com',
        'auto_page_view' => false,
        'default_destination' => 'default',
        'destinations' => [
            'default' => [
                'pixel_id' => 'FB-HARD-1',
                'access_token' => 'fb-hardening-secret-token',
                'test_events' => ['enabled' => false, 'event_code' => null],
            ],
        ],
    ]);
    config()->set('mix-pixel.drivers.tiktok', [
        'enabled' => true,
        'api_version' => 'v1.3',
        'base_url' => 'https://business-api.tiktok.com/open_api',
        'auto_page_view' => false,
        'default_destination' => 'default',
        'destinations' => [
            'default' => [
                'pixel_id' => 'TT-HARD-1',
                'access_token' => 'tt-hardening-secret-token',
                'test_events' => ['enabled' => false, 'event_code' => null],
            ],
        ],
    ]);
});

it('delivers browser-only, server-only, and dual delivery across Facebook and TikTok with identical event ID', function () {
    Http::fake([
        'https://graph.facebook.com/v23.0/FB-HARD-1/events' => Http::response(['events_received' => 1], 200),
        'https://business-api.tiktok.com/open_api/v1.3/event/track/' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    // Browser-only
    $browserOnly = MixPixel::track(ConversionEvent::ViewContent, value: 80.0)
        ->eventId('evt-browser-only')
        ->toBrowser()
        ->dispatch();

    expect($browserOnly->forMethod(DeliveryMethod::Browser))->toHaveCount(2)
        ->and($browserOnly->forMethod(DeliveryMethod::Server))->toHaveCount(0);

    // Server-only
    $serverOnly = MixPixel::track(ConversionEvent::Lead)
        ->eventId('evt-server-only')
        ->source(EventSource::Email)
        ->toServer()
        ->dispatch();

    expect($serverOnly->forMethod(DeliveryMethod::Browser))->toHaveCount(0)
        ->and($serverOnly->forMethod(DeliveryMethod::Server))->toHaveCount(2);

    // Dual delivery with identical event_id
    $dual = MixPixel::track(ConversionEvent::Purchase, value: 1500.0, currency: 'EGP')
        ->eventId('evt-dual-999')
        ->source(EventSource::Website)
        ->contents([new ContentItem(id: 'SKU-9', quantity: 1, price: 1500.0)])
        ->customer(new CustomerData(email: 'dual@example.com', phone: '+201001234567'))
        ->toBoth()
        ->dispatch();

    expect($dual->allSucceeded())->toBeTrue()
        ->and($dual->forDriver(Driver::Facebook)[0]->status)->toBe(DeliveryStatus::Collected)
        ->and($dual->forDriver(Driver::Facebook)[1]->status)->toBe(DeliveryStatus::Delivered)
        ->and($dual->forDriver(Driver::TikTok)[0]->status)->toBe(DeliveryStatus::Collected)
        ->and($dual->forDriver(Driver::TikTok)[1]->status)->toBe(DeliveryStatus::Delivered);

    $eventsHtml = Blade::render('<x-mix-pixel::events />');

    expect($eventsHtml)->toContain('"eventID":"evt-dual-999"')
        ->and($eventsHtml)->toContain('"event_id":"evt-dual-999"')
        ->and($eventsHtml)->toContain('fbq(\'track\',"Purchase"')
        ->and($eventsHtml)->toContain('ttq.instance("TT-HARD-1").track("CompletePayment"');

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'graph.facebook.com') && ($r->data()['data'][0]['event_id'] ?? null) === 'evt-dual-999');
    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'business-api.tiktok.com') && ($r->data()['data'][0]['event_id'] ?? null) === 'evt-dual-999');
});

it('isolates per-operation driver overrides without mutating global config or sibling calls', function () {
    Http::fake([
        'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        'https://business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    $fbOnly = MixPixel::track(ConversionEvent::Lead)
        ->drivers([Driver::Facebook])
        ->toServer()
        ->dispatch();

    $ttOnly = MixPixel::track(ConversionEvent::Lead)
        ->for(Driver::TikTok)
        ->toServer()
        ->dispatch();

    $defaultBoth = MixPixel::track(ConversionEvent::Purchase, value: 100.0)
        ->toServer()
        ->dispatch();

    expect($fbOnly->all())->toHaveCount(1)
        ->and($fbOnly->all()[0]->driver)->toBe(Driver::Facebook)
        ->and($ttOnly->all())->toHaveCount(1)
        ->and($ttOnly->all()[0]->driver)->toBe(Driver::TikTok)
        ->and($defaultBoth->all())->toHaveCount(2)
        ->and(config('mix-pixel.defaults.drivers'))->toBe(['facebook', 'tiktok']);
});

it('supports source and delivery independence for App and Email server events', function () {
    Http::fake([
        'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        'https://business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    MixPixel::track(ConversionEvent::CompleteRegistration)
        ->source(EventSource::App)
        ->toServer()
        ->dispatch();

    MixPixel::track(ConversionEvent::Lead)
        ->source(EventSource::Email)
        ->toServer()
        ->dispatch();

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'graph.facebook.com') && ($r->data()['data'][0]['action_source'] ?? null) === 'app');
    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'business-api.tiktok.com') && ($r->data()['event_source'] ?? null) === 'app');
    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'graph.facebook.com') && ($r->data()['data'][0]['action_source'] ?? null) === 'email');
    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'business-api.tiktok.com') && ($r->data()['event_source'] ?? null) === 'crm');
});

it('executes full checkout redirect flow with immediate server delivery and one-time deferred browser scripts across both drivers', function () {
    Http::fake([
        'https://graph.facebook.com/v23.0/FB-HARD-1/events' => Http::response(['events_received' => 1], 200),
        'https://business-api.tiktok.com/open_api/v1.3/event/track/' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    Route::middleware('web')->post('/order/checkout', function () {
        $customer = new CustomerData(
            email: 'vip-customer@example.com',
            phone: '+201099887766',
        );

        MixPixel::track(ConversionEvent::Purchase, value: 2400.0, currency: 'EGP')
            ->eventId('order-flow-2026')
            ->source(EventSource::Website)
            ->sourceUrl('https://shop.example.com/order/checkout')
            ->customer($customer)
            ->searchTerm('</script><script>xss()</script>')
            ->deferBrowser()
            ->toServer()
            ->dispatch();

        return redirect('/order/thank-you');
    });

    Route::middleware(['web', 'mix-pixel.restore-deferred'])->get('/order/thank-you', function () {
        return Blade::render('<head><x-mix-pixel::scripts /></head><body><x-mix-pixel::events /></body>');
    });

    $html = (string) followingRedirects()->post('/order/checkout')->assertOk()->getContent();

    // Base scripts emitted once per driver.
    expect(substr_count($html, 'fbevents.js'))->toBe(1)
        ->and(substr_count($html, 'analytics.tiktok.com/i18n/pixel/events.js'))->toBe(1)
        // Both drivers fired with exact same event_id.
        ->and($html)->toContain('"eventID":"order-flow-2026"')
        ->and($html)->toContain('"event_id":"order-flow-2026"')
        // Privacy & XSS guarantees.
        ->and($html)->not->toContain('vip-customer@example.com')
        ->and($html)->not->toContain('+201099887766')
        ->and($html)->not->toContain('fb-hardening-secret-token')
        ->and($html)->not->toContain('tt-hardening-secret-token')
        ->and($html)->not->toContain('</script><script>xss()</script>');

    // Server delivery happened immediately during POST with identical event_id.
    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'graph.facebook.com') && ($r->data()['data'][0]['event_id'] ?? null) === 'order-flow-2026');
    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'business-api.tiktok.com') && ($r->data()['data'][0]['event_id'] ?? null) === 'order-flow-2026');

    // Reloading thank-you page must NOT emit the deferred events a second time.
    $reloadHtml = (string) get('/order/thank-you')->assertOk()->getContent();

    expect($reloadHtml)->not->toContain('order-flow-2026');
});

it('never leaks tokens or raw PII across diagnostics or serialized queue jobs', function () {
    Http::fake([
        'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        'https://business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    $builder = MixPixel::track(ConversionEvent::Purchase, value: 500.0)
        ->eventId('audit-evt-1')
        ->customer(new CustomerData(email: 'audit-secret@example.com', phone: '+201011223344'));

    $report = $builder->toServer()->dispatch();
    $diagnosticJson = json_encode($report->toDiagnosticArray());
    $serializedJob = serialize(new SendServerConversionJob($builder->payload()->toArray(), Driver::Facebook->value, 'default'));

    expect($diagnosticJson)->not->toContain('fb-hardening-secret-token')
        ->and($diagnosticJson)->not->toContain('tt-hardening-secret-token')
        ->and($diagnosticJson)->not->toContain('audit-secret@example.com')
        ->and($diagnosticJson)->not->toContain('+201011223344')
        ->and($serializedJob)->not->toContain('fb-hardening-secret-token')
        ->and($serializedJob)->not->toContain('tt-hardening-secret-token');

    artisan('mix-pixel:diagnose')
        ->doesntExpectOutputToContain('fb-hardening-secret-token')
        ->doesntExpectOutputToContain('tt-hardening-secret-token')
        ->assertSuccessful();
});

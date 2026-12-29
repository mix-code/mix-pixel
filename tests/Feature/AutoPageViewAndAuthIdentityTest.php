<?php

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Facades\MixPixel;

use function Pest\Laravel\followingRedirects;
use function Pest\Laravel\post;

function makeTestAuthUser(int|string $id, string $email): Authenticatable
{
    $user = new class extends Authenticatable
    {
        protected $guarded = [];
    };

    $user->forceFill([
        'id' => $id,
        'email' => $email,
    ]);

    return $user;
}

beforeEach(function () {
    config()->set('mix-pixel.enabled', true);
    config()->set('mix-pixel.auto_page_view', [
        'enabled' => true,
        'delivery' => ['browser', 'server'],
    ]);
    config()->set('mix-pixel.identity', [
        'auto_resolve_authenticated_user' => true,
        'guard' => null,
        'email_attribute' => 'email',
    ]);
    config()->set('mix-pixel.drivers.facebook', [
        'enabled' => true,
        'api_version' => 'v23.0',
        'base_url' => 'https://graph.facebook.com',
        'auto_page_view' => true,
        'default_destination' => 'default',
        'destinations' => [
            'default' => [
                'pixel_id' => 'FB-APV-1',
                'access_token' => 'fb-apv-secret',
                'test_events' => ['enabled' => false, 'event_code' => null],
            ],
        ],
    ]);
    config()->set('mix-pixel.drivers.tiktok', [
        'enabled' => true,
        'api_version' => 'v1.3',
        'base_url' => 'https://business-api.tiktok.com/open_api',
        'auto_page_view' => true,
        'default_destination' => 'default',
        'destinations' => [
            'default' => [
                'pixel_id' => 'TT-APV-1',
                'access_token' => 'tt-apv-secret',
                'test_events' => ['enabled' => false, 'event_code' => null],
            ],
        ],
    ]);
});

it('dispatches auto PageView by default with the exact same event_id across browser and server', function () {
    Http::fake([
        'https://graph.facebook.com/v23.0/FB-APV-1/events' => Http::response(['events_received' => 1], 200),
        'https://business-api.tiktok.com/open_api/v1.3/event/track/' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    $scripts = Blade::render('<x-mix-pixel::scripts />');
    $events = Blade::render('<x-mix-pixel::events />');
    $secondEvents = Blade::render('<x-mix-pixel::events />');

    // Base script only initializes pixels — no un-deduplicated PageView.
    expect($scripts)->toContain('fbq(\'init\', "FB-APV-1");')
        ->and($scripts)->not->toContain("fbq('track', 'PageView')")
        ->and($scripts)->not->toContain('.page();');

    preg_match('/"eventID":"([^"]+)"/', $events, $fbMatch);
    preg_match('/"event_id":"([^"]+)"/', $events, $ttMatch);

    expect($fbMatch[1] ?? null)->not->toBeNull()
        ->and($ttMatch[1] ?? null)->not->toBeNull()
        ->and($fbMatch[1])->toBe($ttMatch[1])
        ->and($events)->toContain('fbq(\'track\',"PageView"')
        ->and($events)->toContain('ttq.instance("TT-APV-1").track("PageView"')
        ->and(trim($secondEvents))->toBe('');

    $sharedEventId = $fbMatch[1];

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'graph.facebook.com')
        && ($r->data()['data'][0]['event_name'] ?? null) === 'PageView'
        && ($r->data()['data'][0]['event_id'] ?? null) === $sharedEventId);

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'business-api.tiktok.com')
        && ($r->data()['data'][0]['event'] ?? null) === 'PageView'
        && ($r->data()['data'][0]['event_id'] ?? null) === $sharedEventId);
});

it('opts out of auto PageView globally, per driver, per request, and when manually tracked', function () {
    Http::fake([
        'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        'https://business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    // 1. Global opt-out
    config()->set('mix-pixel.auto_page_view.enabled', false);
    expect(trim(Blade::render('<x-mix-pixel::events />')))->toBe('');
    Http::assertNothingSent();

    // 2. Per-request opt-out
    config()->set('mix-pixel.auto_page_view.enabled', true);
    MixPixel::withoutAutoPageView();
    expect(trim(Blade::render('<x-mix-pixel::events />')))->toBe('');
    Http::assertNothingSent();

    // 3. Per-driver opt-out (Facebook off, TikTok on)
    MixPixel::withAutoPageView();
    config()->set('mix-pixel.drivers.facebook.auto_page_view', false);
    $html = Blade::render('<x-mix-pixel::events />');

    expect($html)->not->toContain('fbq(\'track\',"PageView"')
        ->and($html)->toContain('ttq.instance("TT-APV-1").track("PageView"');

    Http::assertNotSent(fn (Request $r): bool => str_contains($r->url(), 'graph.facebook.com'));
    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'business-api.tiktok.com'));
});

it('skips duplicate auto PageView when PageView was already manually tracked in the same request', function () {
    Http::fake([
        'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        'https://business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    MixPixel::track(ConversionEvent::PageView)
        ->eventId('manual-pv-1')
        ->dispatch();

    $events = Blade::render('<x-mix-pixel::events />');

    expect(substr_count($events, '"eventID":"manual-pv-1"'))->toBe(1)
        ->and(substr_count($events, 'fbq(\'track\',"PageView"'))->toBe(1)
        ->and(substr_count($events, 'ttq.instance("TT-APV-1").track("PageView"'))->toBe(1);

    Http::assertSentCount(2);
});

it('automatically includes hashed em and external_id for authenticated users on auto PageView and manual events', function () {
    Http::fake([
        'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        'https://business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    $user = makeTestAuthUser(42, 'AuthUser@Example.COM');
    Auth::setUser($user);

    // Auto PageView picks up authenticated user
    Blade::render('<x-mix-pixel::events />');

    $expectedEmailHash = hash('sha256', 'authuser@example.com');
    $expectedExternalIdHash = hash('sha256', '42');

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'graph.facebook.com')
        && ($r->data()['data'][0]['user_data']['em'] ?? null) === [$expectedEmailHash]
        && ($r->data()['data'][0]['user_data']['external_id'] ?? null) === [$expectedExternalIdHash]);

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'business-api.tiktok.com')
        && ($r->data()['data'][0]['user']['email'] ?? null) === $expectedEmailHash
        && ($r->data()['data'][0]['user']['external_id'] ?? null) === $expectedExternalIdHash);

    // Explicit CustomerData email overrides default while still filling external_id
    MixPixel::track(ConversionEvent::Lead)
        ->eventId('explicit-override-1')
        ->for(Driver::Facebook)
        ->customer(new CustomerData(email: 'override@example.com'))
        ->toServer()
        ->dispatch();

    Http::assertSent(fn (Request $r): bool => ($r->data()['data'][0]['event_id'] ?? null) === 'explicit-override-1'
        && ($r->data()['data'][0]['user_data']['em'] ?? null) === [hash('sha256', 'override@example.com')]
        && ($r->data()['data'][0]['user_data']['external_id'] ?? null) === [$expectedExternalIdHash]);
});

it('omits em and external_id for guests or when auto_resolve_authenticated_user is disabled', function () {
    Http::fake([
        'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
    ]);

    MixPixel::track(ConversionEvent::Lead)
        ->eventId('guest-evt')
        ->for(Driver::Facebook)
        ->toServer()
        ->dispatch();

    Http::assertSent(fn (Request $r): bool => ($r->data()['data'][0]['event_id'] ?? null) === 'guest-evt'
        && ! isset($r->data()['data'][0]['user_data']['em'])
        && ! isset($r->data()['data'][0]['user_data']['external_id']));

    $user = makeTestAuthUser(7, 'disabled@example.com');
    Auth::setUser($user);
    config()->set('mix-pixel.identity.auto_resolve_authenticated_user', false);

    MixPixel::track(ConversionEvent::Lead)
        ->eventId('optout-evt')
        ->for(Driver::Facebook)
        ->toServer()
        ->dispatch();

    Http::assertSent(fn (Request $r): bool => ($r->data()['data'][0]['event_id'] ?? null) === 'optout-evt'
        && ! isset($r->data()['data'][0]['user_data']['em'])
        && ! isset($r->data()['data'][0]['user_data']['external_id']));
});

it('still strips authenticated user PII from deferred browser session flash storage', function () {
    $user = makeTestAuthUser(99, 'session-secret@example.com');
    Auth::setUser($user);
    config()->set('mix-pixel.auto_page_view.enabled', false);

    Route::middleware('web')->post('/defer-auth', function () {
        MixPixel::track(ConversionEvent::Lead)
            ->eventId('defer-auth-1')
            ->for(Driver::Facebook)
            ->defer();

        return response()->json(['raw' => json_encode(session('mix_pixel.deferred_events'))]);
    });

    $raw = (string) post('/defer-auth')->assertOk()->json('raw');

    expect($raw)->toContain('defer-auth-1')
        ->and($raw)->toContain('"customer":null')
        ->and($raw)->not->toContain('session-secret@example.com')
        ->and($raw)->not->toContain(hash('sha256', 'session-secret@example.com'));

    Route::middleware(['web', 'mix-pixel.restore-deferred'])->get('/after-defer', fn () => Blade::render('<x-mix-pixel::events />'));

    $html = (string) followingRedirects()->post('/defer-auth')->assertOk()->getContent();
    expect($html)->not->toContain('session-secret@example.com');
});

it('automatically resolves request context (IP, user agent, _fbp, _fbc, _ttp, ttclid) and lets explicit values override', function () {
    Http::fake([
        'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        'https://business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'], 200),
    ]);

    $request = Illuminate\Http\Request::create(
        uri: '/checkout?ttclid=tt_click_auto',
        method: 'GET',
        cookies: [
            '_fbp' => 'fb.1.100.auto',
            '_fbc' => 'fb.1.100.click',
            '_ttp' => 'ttp_auto_cookie',
        ],
        server: [
            'REMOTE_ADDR' => '203.0.113.42',
            'HTTP_USER_AGENT' => 'MixPixelTestAgent/2.0',
        ],
    );

    app()->instance('request', $request);

    // 1. Automatic fetch with no explicit CustomerData
    MixPixel::track(ConversionEvent::ViewContent)
        ->eventId('ctx-auto-1')
        ->dispatch();

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'graph.facebook.com')
        && ($r->data()['data'][0]['event_id'] ?? null) === 'ctx-auto-1'
        && ($r->data()['data'][0]['user_data']['client_ip_address'] ?? null) === '203.0.113.42'
        && ($r->data()['data'][0]['user_data']['client_user_agent'] ?? null) === 'MixPixelTestAgent/2.0'
        && ($r->data()['data'][0]['user_data']['fbp'] ?? null) === 'fb.1.100.auto'
        && ($r->data()['data'][0]['user_data']['fbc'] ?? null) === 'fb.1.100.click');

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'business-api.tiktok.com')
        && ($r->data()['data'][0]['event_id'] ?? null) === 'ctx-auto-1'
        && ($r->data()['data'][0]['user']['ip'] ?? null) === '203.0.113.42'
        && ($r->data()['data'][0]['user']['user_agent'] ?? null) === 'MixPixelTestAgent/2.0'
        && ($r->data()['data'][0]['user']['ttp'] ?? null) === 'ttp_auto_cookie'
        && ($r->data()['data'][0]['user']['ttclid'] ?? null) === 'tt_click_auto');

    // 2. Explicit override keeps overridden field and auto-fills remaining ones
    MixPixel::track(ConversionEvent::Lead)
        ->eventId('ctx-override-1')
        ->customer(new CustomerData(
            clientIpAddress: '198.51.100.7',
            fbp: 'fb.1.override',
        ))
        ->dispatch();

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'graph.facebook.com')
        && ($r->data()['data'][0]['event_id'] ?? null) === 'ctx-override-1'
        && ($r->data()['data'][0]['user_data']['client_ip_address'] ?? null) === '198.51.100.7'
        && ($r->data()['data'][0]['user_data']['client_user_agent'] ?? null) === 'MixPixelTestAgent/2.0'
        && ($r->data()['data'][0]['user_data']['fbp'] ?? null) === 'fb.1.override'
        && ($r->data()['data'][0]['user_data']['fbc'] ?? null) === 'fb.1.100.click');

    // 3. Opt-out disables automatic request context enrichment
    config()->set('mix-pixel.identity.auto_resolve_request_context', false);

    MixPixel::track(ConversionEvent::Lead)
        ->eventId('ctx-optout-1')
        ->for(Driver::Facebook)
        ->toServer()
        ->dispatch();

    Http::assertSent(fn (Request $r): bool => ($r->data()['data'][0]['event_id'] ?? null) === 'ctx-optout-1'
        && ! isset($r->data()['data'][0]['user_data']['client_ip_address'])
        && ! isset($r->data()['data'][0]['user_data']['fbp']));
});

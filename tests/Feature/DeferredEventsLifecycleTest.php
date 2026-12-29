<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use MixCode\MixPixel\Core\Contracts\BrowserDriver;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Core\Exceptions\MissingSessionException;
use MixCode\MixPixel\Core\Support\SafeJsonEncoder;
use MixCode\MixPixel\Facades\MixPixel;

use function Pest\Laravel\followingRedirects;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

function registerDeferredStubBrowserDriver(Driver $driver): void
{
    MixPixel::registerDriver(new class($driver) implements BrowserDriver
    {
        public function __construct(private readonly Driver $driver) {}

        public function driver(): Driver
        {
            return $this->driver;
        }

        public function capabilities(): array
        {
            return [DeliveryMethod::Browser];
        }

        public function renderBaseScript(DestinationConfig $destination): string
        {
            return '<script data-base="'.$this->driver->value.'" data-pixel="'.$destination->pixelId.'"></script>';
        }

        public function renderEventScript(ConversionPayload $payload, DestinationConfig $destination, bool $multiplePixels = false): string
        {
            return '<script data-driver="'.$this->driver->value.'" data-event="'.$payload->eventName().'" data-id="'.$payload->eventId.'">'.SafeJsonEncoder::encode([
                'source' => $payload->source->value,
                'destination' => $destination->name,
                'value' => $payload->value,
            ]).'</script>';
        }
    });
}

beforeEach(function () {
    config()->set('mix-pixel.auto_page_view.enabled', false);
    config()->set('mix-pixel.drivers.facebook', [
        'enabled' => true,
        'default_destination' => 'default',
        'destinations' => [
            'default' => ['pixel_id' => 'FB-1', 'access_token' => 'tok'],
        ],
    ]);
    config()->set('mix-pixel.drivers.tiktok', [
        'enabled' => true,
        'default_destination' => 'default',
        'destinations' => [
            'default' => ['pixel_id' => 'TT-1', 'access_token' => 'tok'],
        ],
    ]);

    registerDeferredStubBrowserDriver(Driver::Facebook);
    registerDeferredStubBrowserDriver(Driver::TikTok);
});

it('persists multiple deferred events across redirect in order without overwriting and consumes them once', function () {
    Route::middleware('web')->post('/checkout', function () {
        MixPixel::track(ConversionEvent::AddToCart, value: 50.0, currency: 'USD')
            ->eventId('evt-first')
            ->for(Driver::Facebook)
            ->source(EventSource::Website)
            ->customer(new CustomerData(email: 'private@example.com'))
            ->defer();

        MixPixel::track(ConversionEvent::Purchase, value: 150.0, currency: 'USD')
            ->eventId('evt-second')
            ->for(Driver::TikTok)
            ->source(EventSource::App)
            ->customer(new CustomerData(phone: '+201001234567'))
            ->flash();

        return redirect('/thank-you');
    });

    Route::middleware(['web', 'mix-pixel.restore-deferred'])->get('/thank-you', function () {
        return Blade::render('<x-mix-pixel::scripts /><x-mix-pixel::events />');
    });

    $firstResponse = followingRedirects()->post('/checkout')->assertOk();
    $html = $firstResponse->getContent();

    $firstPos = strpos((string) $html, 'data-id="evt-first"');
    $secondPos = strpos((string) $html, 'data-id="evt-second"');

    expect($firstPos)->not->toBeFalse()
        ->and($secondPos)->not->toBeFalse()
        ->and($firstPos)->toBeLessThan($secondPos)
        ->and($html)->toContain('data-driver="facebook"')
        ->and($html)->toContain('data-driver="tiktok"')
        ->and($html)->toContain('data-event="purchase"')
        ->and($html)->toContain('"source":"app"')
        ->and($html)->not->toContain('private@example.com')
        ->and($html)->not->toContain('+201001234567');

    // Request C: events must be gone after one-time consumption.
    $reloadHtml = get('/thank-you')->assertOk()->getContent();

    expect($reloadHtml)->not->toContain('data-id="evt-first"')
        ->and($reloadHtml)->not->toContain('data-id="evt-second"');
});

it('strips customer PII inside session flash storage', function () {
    Route::middleware('web')->post('/capture', function () {
        MixPixel::track(ConversionEvent::Lead)
            ->eventId('evt-pii')
            ->for(Driver::Facebook)
            ->customer(new CustomerData(email: 'secret-email@example.com', phone: '+201099999999'))
            ->defer();

        return response()->json([
            'raw' => json_encode(session('mix_pixel.deferred_events')),
        ]);
    });

    $raw = (string) post('/capture')->assertOk()->json('raw');

    expect($raw)->toContain('evt-pii')
        ->and($raw)->not->toContain('secret-email@example.com')
        ->and($raw)->not->toContain('+201099999999')
        ->and($raw)->toContain('"customer":null');
});

it('handles missing session according to configured policy and leaves stateless routes unaffected', function () {
    Route::get('/stateless', function () {
        $report = MixPixel::track(ConversionEvent::PageView)
            ->for(Driver::Facebook)
            ->defer();

        return response()->json($report->toDiagnosticArray());
    });

    config()->set('mix-pixel.deferred.missing_session', 'skip');

    $skipResponse = get('/stateless')->assertOk()->json();

    expect($skipResponse['results'][0]['status'])->toBe(DeliveryStatus::Skipped->value)
        ->and($skipResponse['results'][0]['error_code'])->toBe('missing_session');

    Route::middleware('mix-pixel.restore-deferred')->get('/stateless-with-middleware', fn () => 'ok');

    get('/stateless-with-middleware')->assertOk()->assertSee('ok');

    config()->set('mix-pixel.deferred.missing_session', 'throw');

    Route::get('/stateless-throw', function () {
        MixPixel::track(ConversionEvent::PageView)->for(Driver::Facebook)->defer();
    });

    expect(fn () => get('/stateless-throw')->assertStatus(500)->exception)
        ->not->toBeNull();

    // Direct call outside session throws MissingSessionException cleanly.
    expect(fn () => MixPixel::track(ConversionEvent::PageView)->for(Driver::Facebook)->defer())
        ->toThrow(MissingSessionException::class);
});

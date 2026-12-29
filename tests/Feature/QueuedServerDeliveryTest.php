<?php

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\Job as QueueJobContract;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use MixCode\MixPixel\Core\Contracts\DriverRegistry;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Exceptions\MixPixelException;
use MixCode\MixPixel\Core\Exceptions\TransientDeliveryException;
use MixCode\MixPixel\Core\Tracking\DestinationResolver;
use MixCode\MixPixel\Facades\MixPixel;
use MixCode\MixPixel\Laravel\Events\ConversionDispatched;
use MixCode\MixPixel\Laravel\Events\ServerDeliveryCompleted;
use MixCode\MixPixel\Laravel\Events\ServerDeliveryFailed;
use MixCode\MixPixel\Laravel\Jobs\SendServerConversionJob;

beforeEach(function () {
    config()->set('mix-pixel.queue', [
        'enabled' => false,
        'connection' => 'redis',
        'queue' => 'conversions',
        'tries' => 4,
        'backoff' => [5, 30, 120],
    ]);

    config()->set('mix-pixel.drivers.tiktok.enabled', false);
    config()->set('mix-pixel.drivers.facebook', [
        'enabled' => true,
        'api_version' => 'v23.0',
        'base_url' => 'https://graph.facebook.com',
        'default_destination' => 'default',
        'destinations' => [
            'default' => [
                'pixel_id' => 'FB-Q-1',
                'access_token' => 'fb-ultra-secret-queue-token',
                'test_events' => [
                    'enabled' => true,
                    'event_code' => 'SECRET_TEST_CODE',
                ],
            ],
        ],
    ]);
});

it('delivers synchronously by default and emits ConversionDispatched and ServerDeliveryCompleted', function () {
    Queue::fake();
    Event::fake([ConversionDispatched::class, ServerDeliveryCompleted::class, ServerDeliveryFailed::class]);
    Http::fake([
        'https://graph.facebook.com/v23.0/FB-Q-1/events' => Http::response(['events_received' => 1], 200),
    ]);

    $report = MixPixel::track(ConversionEvent::Purchase, value: 100.0, currency: 'USD')
        ->eventId('sync-evt-1')
        ->for(Driver::Facebook)
        ->toServer()
        ->dispatch();

    expect($report->all()[0]->status)->toBe(DeliveryStatus::Delivered);

    Queue::assertNothingPushed();
    Event::assertDispatched(ConversionDispatched::class, fn (ConversionDispatched $e): bool => $e->report->eventId === 'sync-evt-1');
    Event::assertDispatched(ServerDeliveryCompleted::class, fn (ServerDeliveryCompleted $e): bool => $e->result->eventId === 'sync-evt-1');
    Event::assertNotDispatched(ServerDeliveryFailed::class);
});

it('queues server delivery when globally enabled and reports Queued without claiming Delivered', function () {
    config()->set('mix-pixel.queue.enabled', true);

    Queue::fake();
    Event::fake([ConversionDispatched::class, ServerDeliveryCompleted::class, ServerDeliveryFailed::class]);

    $report = MixPixel::track(ConversionEvent::Purchase, value: 250.0, currency: 'USD')
        ->eventId('queued-evt-1')
        ->for(Driver::Facebook)
        ->customer(new CustomerData(email: 'buyer@example.com'))
        ->toServer()
        ->dispatch();

    expect($report->all()[0]->status)->toBe(DeliveryStatus::Queued);

    Event::assertDispatched(ConversionDispatched::class);
    Event::assertNotDispatched(ServerDeliveryCompleted::class);
    Event::assertNotDispatched(ServerDeliveryFailed::class);

    Queue::assertPushedOn('conversions', SendServerConversionJob::class, function (SendServerConversionJob $job): bool {
        $serialized = serialize($job);
        $restored = unserialize($serialized);

        return $job->connection === 'redis'
            && $job->tries === 4
            && $job->backoff() === [5, 30, 120]
            && ! str_contains($serialized, 'fb-ultra-secret-queue-token')
            && ! str_contains($serialized, 'SECRET_TEST_CODE')
            && $restored instanceof SendServerConversionJob
            && ($restored->payloadData['event_id'] ?? null) === 'queued-evt-1';
    });
});

it('respects per-event ->queued() and ->sync() overrides', function () {
    Queue::fake();
    Http::fake([
        'https://graph.facebook.com/v23.0/FB-Q-1/events' => Http::response(['events_received' => 1], 200),
    ]);

    $queued = MixPixel::track(ConversionEvent::Lead)
        ->for(Driver::Facebook)
        ->queued()
        ->toServer()
        ->dispatch();

    config()->set('mix-pixel.queue.enabled', true);

    $synced = MixPixel::track(ConversionEvent::Lead)
        ->for(Driver::Facebook)
        ->sync()
        ->toServer()
        ->dispatch();

    expect($queued->all()[0]->status)->toBe(DeliveryStatus::Queued)
        ->and($synced->all()[0]->status)->toBe(DeliveryStatus::Delivered);

    Queue::assertPushed(SendServerConversionJob::class, 1);
    Http::assertSentCount(1);
});

it('executes queued job preserving event_id and dispatches ServerDeliveryCompleted', function () {
    Queue::fake();
    Event::fake([ServerDeliveryCompleted::class, ServerDeliveryFailed::class]);
    Http::fake([
        'https://graph.facebook.com/v23.0/FB-Q-1/events' => Http::response(['events_received' => 1], 200),
    ]);

    MixPixel::track(ConversionEvent::Purchase, value: 90.0, currency: 'USD')
        ->eventId('retry-stable-id')
        ->for(Driver::Facebook)
        ->queued()
        ->toServer()
        ->dispatch();

    Queue::assertPushed(SendServerConversionJob::class, function (SendServerConversionJob $job): bool {
        $job->handle(
            app(DriverRegistry::class),
            app(DestinationResolver::class),
            app(Dispatcher::class),
        );

        return true;
    });

    Http::assertSent(fn (Request $r): bool => $r->data()['data'][0]['event_id'] === 'retry-stable-id');
    Event::assertDispatched(ServerDeliveryCompleted::class, fn (ServerDeliveryCompleted $e): bool => $e->result->eventId === 'retry-stable-id');
    Event::assertNotDispatched(ServerDeliveryFailed::class);
});

it('throws TransientDeliveryException for HTTP 429 and 500 so Laravel retries with backoff', function (int $status) {
    Event::fake([ServerDeliveryCompleted::class, ServerDeliveryFailed::class]);
    Http::fake([
        'https://graph.facebook.com/v23.0/FB-Q-1/events' => Http::response(['error' => ['code' => 2, 'message' => 'Temporary']], $status),
    ]);

    $payload = MixPixel::track(ConversionEvent::Lead)
        ->eventId('transient-1')
        ->for(Driver::Facebook)
        ->payload();

    $job = new SendServerConversionJob($payload->toArray(), Driver::Facebook->value, 'default', tries: 3, backoffSeconds: [10, 60]);

    expect(fn () => $job->handle(app(DriverRegistry::class), app(DestinationResolver::class), app(Dispatcher::class)))
        ->toThrow(TransientDeliveryException::class);

    Event::assertDispatched(ServerDeliveryFailed::class, fn (ServerDeliveryFailed $e): bool => $e->result->isTransient && $e->result->eventId === 'transient-1');
    Event::assertNotDispatched(ServerDeliveryCompleted::class);
})->with([429, 500]);

it('calls fail() without retrying on permanent HTTP 400 and 401 errors', function (int $status) {
    Event::fake([ServerDeliveryCompleted::class, ServerDeliveryFailed::class]);
    Http::fake([
        'https://graph.facebook.com/v23.0/FB-Q-1/events' => Http::response(['error' => ['code' => 190, 'message' => 'Permanent error']], $status),
    ]);

    $payload = MixPixel::track(ConversionEvent::Lead)
        ->eventId('permanent-1')
        ->for(Driver::Facebook)
        ->payload();

    $failedWith = null;
    $mockQueueJob = Mockery::mock(QueueJobContract::class);
    $mockQueueJob->shouldReceive('fail')
        ->once()
        ->withArgs(function ($exception) use (&$failedWith): bool {
            $failedWith = $exception;

            return true;
        });

    $job = new SendServerConversionJob($payload->toArray(), Driver::Facebook->value, 'default');
    $job->setJob($mockQueueJob);

    $job->handle(app(DriverRegistry::class), app(DestinationResolver::class), app(Dispatcher::class));

    expect($failedWith)->toBeInstanceOf(MixPixelException::class);
    Event::assertDispatched(ServerDeliveryFailed::class, fn (ServerDeliveryFailed $e): bool => ! $e->result->isTransient && $e->result->eventId === 'permanent-1');
    Event::assertNotDispatched(ServerDeliveryCompleted::class);
})->with([400, 401]);

it('falls back to direct sync delivery when the resolved queue connection uses the sync driver', function (?string $connection) {
    config()->set('queue.default', 'sync');
    config()->set('queue.connections.sync', ['driver' => 'sync']);
    config()->set('mix-pixel.queue.enabled', true);
    config()->set('mix-pixel.queue.connection', $connection);

    Queue::fake();
    Http::fakeSequence('https://graph.facebook.com/v23.0/FB-Q-1/events')
        ->push(['events_received' => 1], 200)
        ->push(['error' => ['code' => 2, 'message' => 'Temporary outage']], 500);

    $delivered = MixPixel::track(ConversionEvent::Purchase, value: 100.0, currency: 'USD')
        ->eventId('sync-conn-ok')
        ->for(Driver::Facebook)
        ->queued()
        ->toServer()
        ->dispatch();

    $failed = MixPixel::track(ConversionEvent::Purchase, value: 100.0, currency: 'USD')
        ->eventId('sync-conn-fail')
        ->for(Driver::Facebook)
        ->queued()
        ->toServer()
        ->dispatch();

    expect($delivered->all()[0]->status)->toBe(DeliveryStatus::Delivered)
        ->and($failed->all()[0]->status)->toBe(DeliveryStatus::Failed)
        ->and($failed->all()[0]->isTransient)->toBeTrue();

    Queue::assertNothingPushed();
})->with([
    'explicit sync connection' => ['sync'],
    'default queue.default=sync' => [null],
]);

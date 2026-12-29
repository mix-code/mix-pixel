<?php

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Testing\FakeConversionTracker;

describe('FakeConversionTracker', function () {
    it('records tracked and deferred events and exposes assertions', function () {
        $fake = new FakeConversionTracker;
        $fake->assertNothingTracked();

        $report = $fake->track(ConversionEvent::Purchase, value: 250.0, currency: 'USD')
            ->eventId('ord-55')
            ->for(Driver::Facebook)
            ->deferBrowser()
            ->toServer()
            ->dispatch();

        $fake->track(CustomEvent::make('DemoRequested'))
            ->for(Driver::TikTok)
            ->queued()
            ->toServer()
            ->dispatch();

        expect($report->forDriver(Driver::Facebook)[0]->status)->toBe(DeliveryStatus::Deferred)
            ->and($report->forDriver(Driver::Facebook)[1]->status)->toBe(DeliveryStatus::Delivered)
            ->and($fake->recorded()[1]->report->all()[0]->status)->toBe(DeliveryStatus::Queued);

        $fake->assertTrackedCount(2)
            ->assertTracked(ConversionEvent::Purchase, fn (ConversionPayload $p): bool => $p->value === 250.0)
            ->assertNotTracked(ConversionEvent::Lead)
            ->assertDeferred(ConversionEvent::Purchase)
            ->assertSentToDriver(Driver::Facebook, ConversionEvent::Purchase)
            ->assertSentToDriver(Driver::TikTok, CustomEvent::make('DemoRequested'))
            ->assertEventId('ord-55');
    });
});

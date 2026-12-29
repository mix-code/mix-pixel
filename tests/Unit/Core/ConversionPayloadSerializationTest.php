<?php

use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;

describe('ConversionPayload', function () {
    it('round-trips standard and custom events cleanly', function () {
        $payload = new ConversionPayload(
            event: ConversionEvent::Purchase,
            eventId: 'evt-12345',
            occurredAt: new DateTimeImmutable('2026-12-29T05:00:00+00:00'),
            source: EventSource::Website,
            value: 1200.5,
            currency: 'EGP',
            contents: [new ContentItem(id: 'SKU-1', quantity: 2, price: 600.25)],
            contentIds: ['SKU-1'],
            contentType: 'product',
            contentName: 'Order #42',
            searchTerm: null,
            orderId: 'ORD-42',
            sourceUrl: 'https://example.com/checkout',
            referrer: 'https://example.com/cart',
            customer: new CustomerData(email: 'buyer@example.com', phone: '+201001234567'),
            customParameters: ['coupon' => 'SAVE10'],
            drivers: [Driver::Facebook, Driver::TikTok],
            destinations: ['facebook' => 'default', 'tiktok' => 'brand_b'],
            deliveryMethods: [DeliveryMethod::Browser, DeliveryMethod::Server],
            deferBrowser: true,
            queueOverride: true,
        );

        $array = $payload->toArray();
        $restored = ConversionPayload::fromArray($array);

        expect($restored)->toEqual($payload)
            ->and($restored->eventName())->toBe('purchase')
            ->and($restored->isCustomEvent())->toBeFalse()
            ->and($restored->destinationFor(Driver::TikTok))->toBe('brand_b')
            ->and($restored->destinationFor(Driver::Facebook))->toBe('default');

        $custom = new ConversionPayload(
            event: CustomEvent::make('SubscriptionRenewed'),
            eventId: 'evt-custom-1',
            occurredAt: new DateTimeImmutable('2026-12-29T05:00:00+00:00'),
            source: EventSource::SystemGenerated,
            drivers: [Driver::Facebook],
            deliveryMethods: [DeliveryMethod::Server],
        );

        $restoredCustom = ConversionPayload::fromArray($custom->toArray());

        expect($restoredCustom)->toEqual($custom)
            ->and($restoredCustom->eventName())->toBe('SubscriptionRenewed')
            ->and($restoredCustom->isCustomEvent())->toBeTrue();
    });

    it('strips customer PII and locks delivery to browser for deferred payloads', function () {
        $payload = new ConversionPayload(
            event: ConversionEvent::Purchase,
            eventId: 'evt-deferred-1',
            occurredAt: new DateTimeImmutable('2026-12-29T05:00:00+00:00'),
            source: EventSource::Website,
            value: 500.0,
            currency: 'USD',
            customer: new CustomerData(email: 'secret@example.com', phone: '+201000000000'),
            drivers: [Driver::Facebook, Driver::TikTok],
            deliveryMethods: [DeliveryMethod::Browser, DeliveryMethod::Server],
            deferBrowser: true,
            queueOverride: true,
        );

        $deferred = $payload->forDeferredBrowser();

        expect($deferred->customer)->toBeNull()
            ->and($deferred->deliveryMethods)->toBe([DeliveryMethod::Browser])
            ->and($deferred->deferBrowser)->toBeFalse()
            ->and($deferred->queueOverride)->toBeNull()
            ->and($deferred->eventId)->toBe('evt-deferred-1')
            ->and($deferred->drivers)->toBe([Driver::Facebook, Driver::TikTok])
            ->and($payload->customer)->not->toBeNull();
    });
});

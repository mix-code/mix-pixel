<?php

use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Data\IdentityHash;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Core\Identity\IdentityHasher;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookActionSourceMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookCustomDataMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookEventMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookUserDataMapper;

describe('Facebook mappers', function () {
    it('maps all standard and custom events', function (ConversionEvent $event, string $expected) {
        $mapper = new FacebookEventMapper;

        expect($mapper->map($event))->toBe($expected)
            ->and($mapper->isCustom($event))->toBeFalse();
    })->with([
        [ConversionEvent::PageView, 'PageView'],
        [ConversionEvent::ViewContent, 'ViewContent'],
        [ConversionEvent::Search, 'Search'],
        [ConversionEvent::Lead, 'Lead'],
        [ConversionEvent::CompleteRegistration, 'CompleteRegistration'],
        [ConversionEvent::AddToCart, 'AddToCart'],
        [ConversionEvent::InitiateCheckout, 'InitiateCheckout'],
        [ConversionEvent::Purchase, 'Purchase'],
    ]);

    it('identifies custom events accurately', function () {
        $mapper = new FacebookEventMapper;
        $custom = CustomEvent::make('BookedDemo');

        expect($mapper->map($custom))->toBe('BookedDemo')
            ->and($mapper->isCustom($custom))->toBeTrue();
    });

    it('maps all 9 event sources to Meta action_source values', function (EventSource $source, string $expected) {
        expect((new FacebookActionSourceMapper)->map($source))->toBe($expected);
    })->with([
        [EventSource::Website, 'website'],
        [EventSource::App, 'app'],
        [EventSource::Email, 'email'],
        [EventSource::PhoneCall, 'phone_call'],
        [EventSource::Chat, 'chat'],
        [EventSource::PhysicalStore, 'physical_store'],
        [EventSource::SystemGenerated, 'system_generated'],
        [EventSource::BusinessMessaging, 'business_messaging'],
        [EventSource::Other, 'other'],
    ]);

    it('hashes PII into single-element lowercase SHA-256 arrays and leaves technical fields plaintext', function () {
        $preHashedEmail = IdentityHash::sha256(hash('sha256', 'prehashed@example.com'));
        $mapper = new FacebookUserDataMapper(new IdentityHasher);

        $mapped = $mapper->map(new CustomerData(
            email: $preHashedEmail,
            phone: '+20 (100) 123-4567',
            firstName: 'Mohamed',
            country: 'EG',
            externalId: 'usr-10',
            clientIpAddress: '192.0.2.1',
            clientUserAgent: 'Mozilla/5.0',
            fbp: 'fb.1.123.456',
            fbc: 'fb.1.123.click',
        ));

        expect($mapped)->toBe([
            'em' => [$preHashedEmail->value],
            'ph' => [hash('sha256', '201001234567')],
            'fn' => [hash('sha256', 'mohamed')],
            'country' => [hash('sha256', 'eg')],
            'external_id' => [hash('sha256', 'usr-10')],
            'client_ip_address' => '192.0.2.1',
            'client_user_agent' => 'Mozilla/5.0',
            'fbc' => 'fb.1.123.click',
            'fbp' => 'fb.1.123.456',
        ]);
    });

    it('maps custom_data including contents, num_items, currency, search_string, and order_id', function () {
        $payload = new ConversionPayload(
            event: ConversionEvent::Purchase,
            eventId: 'evt-fb-1',
            occurredAt: new DateTimeImmutable,
            source: EventSource::Website,
            value: 300.0,
            currency: 'egp',
            contents: [
                new ContentItem(id: 'SKU-1', quantity: 2, price: 100.0),
                new ContentItem(id: 'SKU-2', quantity: 1, price: 100.0),
            ],
            contentType: 'product',
            contentName: 'Cart Order',
            searchTerm: 'shoes',
            orderId: 'ORD-77',
            customParameters: ['coupon' => 'WELCOME'],
        );

        expect((new FacebookCustomDataMapper)->map($payload))->toBe([
            'coupon' => 'WELCOME',
            'value' => 300.0,
            'currency' => 'EGP',
            'content_ids' => ['SKU-1', 'SKU-2'],
            'contents' => [
                ['id' => 'SKU-1', 'quantity' => 2, 'item_price' => 100.0],
                ['id' => 'SKU-2', 'quantity' => 1, 'item_price' => 100.0],
            ],
            'num_items' => 3,
            'content_type' => 'product',
            'content_name' => 'Cart Order',
            'search_string' => 'shoes',
            'order_id' => 'ORD-77',
        ]);
    });
});

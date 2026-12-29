<?php

use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Data\IdentityHash;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Core\Identity\IdentityHasher;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokEventMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokEventSourceMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokPropertiesMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokUserDataMapper;

describe('TikTok mappers', function () {
    it('maps standard and custom events including Lead -> SubmitForm and Purchase -> CompletePayment', function (ConversionEvent $event, string $expected) {
        expect((new TikTokEventMapper)->map($event))->toBe($expected);
    })->with([
        [ConversionEvent::PageView, 'PageView'],
        [ConversionEvent::ViewContent, 'ViewContent'],
        [ConversionEvent::Search, 'Search'],
        [ConversionEvent::Lead, 'SubmitForm'],
        [ConversionEvent::CompleteRegistration, 'CompleteRegistration'],
        [ConversionEvent::AddToCart, 'AddToCart'],
        [ConversionEvent::InitiateCheckout, 'InitiateCheckout'],
        [ConversionEvent::Purchase, 'CompletePayment'],
    ]);

    it('passes custom event names through unchanged', function () {
        expect((new TikTokEventMapper)->map(CustomEvent::make('TrialActivated')))->toBe('TrialActivated');
    });

    it('maps event sources and returns null for EventSource::Other', function (EventSource $source, ?string $expected) {
        expect((new TikTokEventSourceMapper)->map($source))->toBe($expected);
    })->with([
        [EventSource::Website, 'web'],
        [EventSource::App, 'app'],
        [EventSource::PhysicalStore, 'offline'],
        [EventSource::PhoneCall, 'offline'],
        [EventSource::Email, 'crm'],
        [EventSource::Chat, 'crm'],
        [EventSource::BusinessMessaging, 'crm'],
        [EventSource::SystemGenerated, 'crm'],
        [EventSource::Other, null],
    ]);

    it('hashes email, phone, and external_id as SHA-256 strings and keeps ip, user_agent, ttp, and ttclid plaintext', function () {
        $preHashed = IdentityHash::sha256(hash('sha256', 'tt@example.com'));
        $mapper = new TikTokUserDataMapper(new IdentityHasher);

        $mapped = $mapper->map(new CustomerData(
            email: $preHashed,
            phone: '+20 100 555 0000',
            externalId: 'cust-9',
            clientIpAddress: '203.0.113.5',
            clientUserAgent: 'TikTokAgent/1.0',
            ttp: 'ttp_cookie_value',
            ttclid: 'ttclid_click_value',
        ));

        expect($mapped)->toBe([
            'email' => $preHashed->value,
            'phone' => hash('sha256', '201005550000'),
            'external_id' => hash('sha256', 'cust-9'),
            'ip' => '203.0.113.5',
            'user_agent' => 'TikTokAgent/1.0',
            'ttp' => 'ttp_cookie_value',
            'ttclid' => 'ttclid_click_value',
        ]);
    });

    it('maps properties and contents cleanly', function () {
        $payload = new ConversionPayload(
            event: ConversionEvent::Purchase,
            eventId: 'evt-tt-1',
            occurredAt: new DateTimeImmutable,
            source: EventSource::Website,
            value: 99.99,
            currency: 'usd',
            contents: [
                new ContentItem(id: 'ITEM-1', quantity: 2, price: 49.99, name: 'Jacket', brand: 'MixCode'),
            ],
            contentType: 'product',
            orderId: 'ORD-9',
        );

        expect((new TikTokPropertiesMapper)->map($payload))->toBe([
            'value' => 99.99,
            'currency' => 'USD',
            'contents' => [
                [
                    'content_id' => 'ITEM-1',
                    'quantity' => 2,
                    'content_type' => 'product',
                    'content_name' => 'Jacket',
                    'price' => 49.99,
                    'brand' => 'MixCode',
                ],
            ],
            'content_type' => 'product',
            'order_id' => 'ORD-9',
        ]);
    });
});

<?php

use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Data\IdentityHash;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Exceptions\InvalidEventNameException;
use MixCode\MixPixel\Core\Exceptions\InvalidIdentityHashException;

describe('CustomEvent', function () {
    it('accepts valid custom event names and trims whitespace', function () {
        $event = CustomEvent::make('  Book_Demo-2026 Live  ');

        expect($event->name)->toBe('Book_Demo-2026 Live')
            ->and((string) $event)->toBe('Book_Demo-2026 Live');
    });

    it('rejects invalid custom event names', function (string $name) {
        expect(fn () => CustomEvent::make($name))->toThrow(InvalidEventNameException::class);
    })->with([
        'empty' => '',
        'whitespace only' => '   ',
        'starts with digit' => '1purchase',
        'script tag' => '<script>',
        'special chars' => 'event$name!',
        'too long' => str_repeat('a', 51),
    ]);
});

describe('IdentityHash', function () {
    it('normalizes valid SHA-256 hex strings to lowercase', function () {
        $raw = strtoupper(hash('sha256', 'user@example.com'));
        $hash = IdentityHash::sha256("  {$raw}  ");

        expect($hash->value)->toBe(strtolower($raw))
            ->and((string) $hash)->toBe(strtolower($raw));
    });

    it('rejects invalid hash strings', function (string $invalid) {
        expect(fn () => IdentityHash::sha256($invalid))->toThrow(InvalidIdentityHashException::class);
    })->with([
        'empty' => '',
        'too short' => 'abc123',
        'non-hex chars' => str_repeat('z', 64),
        'too long' => str_repeat('a', 65),
    ]);
});

describe('ContentItem', function () {
    it('round-trips through array serialization', function () {
        $item = new ContentItem(
            id: 'SKU-100',
            quantity: 2,
            price: 49.5,
            name: 'Trail Shoe',
            category: 'Footwear',
            brand: 'MixCode',
            itemType: 'product',
        );

        expect(ContentItem::fromArray($item->toArray()))->toEqual($item);
    });
});

describe('CustomerData', function () {
    it('round-trips raw and pre-hashed fields and provides redacted summary', function () {
        $preHashed = IdentityHash::sha256(hash('sha256', 'user@example.com'));

        $customer = new CustomerData(
            email: $preHashed,
            phone: '+201001234567',
            firstName: 'Mohamed',
            clientIpAddress: '192.0.2.1',
            fbp: 'fb.1.123.456',
            ttclid: 'ttclid_abc',
        );

        $restored = CustomerData::fromArray($customer->toArray());

        expect($restored)->toEqual($customer)
            ->and($restored->email)->toBeInstanceOf(IdentityHash::class)
            ->and($restored->email?->value)->toBe($preHashed->value)
            ->and($customer->redactedSummary())->toBe([
                'email',
                'phone',
                'first_name',
                'client_ip_address',
                'fbp',
                'ttclid',
            ])
            ->and($customer->redactedSummary())->not->toContain('+201001234567')
            ->and($customer->redactedSummary())->not->toContain('Mohamed');
    });
});

describe('DestinationConfig', function () {
    it('validates browser, server, and test event configuration states', function () {
        $disabled = new DestinationConfig(driver: Driver::Facebook, name: 'default', enabled: false, pixelId: '123', accessToken: 'tok');
        $browserOnly = new DestinationConfig(driver: Driver::Facebook, name: 'default', enabled: true, pixelId: '123');
        $full = new DestinationConfig(
            driver: Driver::Facebook,
            name: 'default',
            enabled: true,
            pixelId: '123',
            accessToken: 'tok',
            testEventsEnabled: true,
            testEventCode: 'TEST123',
        );
        $invalidTest = new DestinationConfig(
            driver: Driver::Facebook,
            name: 'default',
            enabled: true,
            pixelId: '123',
            accessToken: 'tok',
            testEventsEnabled: true,
            testEventCode: '   ',
        );

        expect($disabled->isConfiguredForBrowser())->toBeFalse()
            ->and($disabled->isConfiguredForServer())->toBeFalse()
            ->and($browserOnly->isConfiguredForBrowser())->toBeTrue()
            ->and($browserOnly->isConfiguredForServer())->toBeFalse()
            ->and($full->isConfiguredForServer())->toBeTrue()
            ->and($full->hasValidTestEventsConfig())->toBeTrue()
            ->and($full->activeTestEventCode())->toBe('TEST123')
            ->and($invalidTest->hasValidTestEventsConfig())->toBeFalse()
            ->and($invalidTest->activeTestEventCode())->toBeNull();
    });
});

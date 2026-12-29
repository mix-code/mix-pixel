<?php

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DispatchReport;
use MixCode\MixPixel\Core\Data\ResolvedDefaults;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;
use MixCode\MixPixel\Core\Exceptions\InvalidDriverSelectionException;
use MixCode\MixPixel\Core\Tracking\ConversionBuilder;

function makeBuilder(
    ConversionEvent $event = ConversionEvent::Purchase,
    ?float $value = 1200.0,
    ?string $currency = 'egp',
    ?array &$captured = null,
): ConversionBuilder {
    $defaults = new ResolvedDefaults(
        drivers: [Driver::Facebook, Driver::TikTok],
        deliveryMethods: [DeliveryMethod::Browser, DeliveryMethod::Server],
        source: EventSource::Website,
        currency: 'USD',
    );

    return new ConversionBuilder(
        event: $event,
        defaults: $defaults,
        generatedEventId: 'generated-uuid-1',
        onDispatch: function (ConversionPayload $payload) use (&$captured): DispatchReport {
            $captured[] = $payload;

            return new DispatchReport($payload->eventId, $payload->eventName(), []);
        },
        onDefer: function (ConversionPayload $payload) use (&$captured): DispatchReport {
            $captured[] = $payload;

            return new DispatchReport($payload->eventId, $payload->eventName(), []);
        },
        value: $value,
        currency: $currency,
    );
}

describe('ConversionBuilder', function () {
    it('inherits defaults and keeps builder instances immutable across overrides', function () {
        $base = makeBuilder();
        $facebookOnly = $base->for(Driver::Facebook)->toServer();
        $tikTokOnly = $base->drivers([Driver::TikTok, Driver::TikTok])->toBrowser();

        expect($base->payload()->drivers)->toBe([Driver::Facebook, Driver::TikTok])
            ->and($base->payload()->deliveryMethods)->toBe([DeliveryMethod::Browser, DeliveryMethod::Server])
            ->and($base->payload()->currency)->toBe('EGP')
            ->and($facebookOnly->payload()->drivers)->toBe([Driver::Facebook])
            ->and($facebookOnly->payload()->deliveryMethods)->toBe([DeliveryMethod::Server])
            ->and($tikTokOnly->payload()->drivers)->toBe([Driver::TikTok])
            ->and($tikTokOnly->payload()->deliveryMethods)->toBe([DeliveryMethod::Browser]);
    });

    it('rejects empty driver and delivery method overrides', function () {
        $builder = makeBuilder();

        expect(fn () => $builder->drivers([]))->toThrow(InvalidDriverSelectionException::class)
            ->and(fn () => $builder->via([]))->toThrow(InvalidDriverSelectionException::class);
    });

    it('supports chained toBrowser()->toServer() and deferBrowser()->toServer() with identical event ID', function () {
        $both = makeBuilder()->toBrowser()->toServer()->payload();
        $deferredWithServer = makeBuilder()->eventId('order-99')->deferBrowser()->toServer()->payload();
        $serverThenDeferred = makeBuilder()->eventId('order-100')->toServer()->deferBrowser()->payload();

        expect($both->deliveryMethods)->toBe([DeliveryMethod::Browser, DeliveryMethod::Server])
            ->and($deferredWithServer->eventId)->toBe('order-99')
            ->and($deferredWithServer->deferBrowser)->toBeTrue()
            ->and($deferredWithServer->deliveryMethods)->toBe([DeliveryMethod::Browser, DeliveryMethod::Server])
            ->and($serverThenDeferred->deferBrowser)->toBeTrue()
            ->and($serverThenDeferred->deliveryMethods)->toBe([DeliveryMethod::Browser, DeliveryMethod::Server]);
    });

    it('keeps event source independent from delivery method and supports send/flash aliases', function () {
        $captured = [];
        $builder = makeBuilder(captured: $captured);

        $builder->source(EventSource::App)->toServer()->send();
        $builder->source(EventSource::Email)->destination(Driver::Facebook, 'crm')->flash();

        expect($captured)->toHaveCount(2)
            ->and($captured[0]->source)->toBe(EventSource::App)
            ->and($captured[0]->deliveryMethods)->toBe([DeliveryMethod::Server])
            ->and($captured[1]->source)->toBe(EventSource::Email)
            ->and($captured[1]->destinationFor(Driver::Facebook))->toBe('crm');
    });
});

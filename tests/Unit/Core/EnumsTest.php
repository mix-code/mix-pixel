<?php

use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Enums\EventSource;

describe('Core enums', function () {
    it('defines expected backed string values for Driver', function () {
        expect(array_column(Driver::cases(), 'value'))->toBe(['facebook', 'tiktok']);
    });

    it('defines expected backed string values for ConversionEvent', function () {
        expect(array_column(ConversionEvent::cases(), 'value'))->toBe([
            'page_view',
            'view_content',
            'search',
            'lead',
            'complete_registration',
            'add_to_cart',
            'initiate_checkout',
            'purchase',
        ]);
    });

    it('defines expected backed string values for EventSource', function () {
        expect(array_column(EventSource::cases(), 'value'))->toBe([
            'website',
            'app',
            'email',
            'phone_call',
            'chat',
            'physical_store',
            'system_generated',
            'business_messaging',
            'other',
        ]);
    });

    it('defines expected backed string values for DeliveryMethod', function () {
        expect(array_column(DeliveryMethod::cases(), 'value'))->toBe(['browser', 'server']);
    });

    it('classifies DeliveryStatus success and failure states accurately', function () {
        expect(DeliveryStatus::Delivered->isSuccessful())->toBeTrue()
            ->and(DeliveryStatus::Collected->isSuccessful())->toBeTrue()
            ->and(DeliveryStatus::Deferred->isSuccessful())->toBeTrue()
            ->and(DeliveryStatus::Queued->isSuccessful())->toBeTrue()
            ->and(DeliveryStatus::Skipped->isSuccessful())->toBeFalse()
            ->and(DeliveryStatus::Unsupported->isSuccessful())->toBeFalse()
            ->and(DeliveryStatus::Failed->isSuccessful())->toBeFalse()
            ->and(DeliveryStatus::InvalidConfiguration->isSuccessful())->toBeFalse()
            ->and(DeliveryStatus::Failed->isFailure())->toBeTrue()
            ->and(DeliveryStatus::InvalidConfiguration->isFailure())->toBeTrue()
            ->and(DeliveryStatus::Skipped->isFailure())->toBeFalse()
            ->and(DeliveryStatus::Unsupported->isFailure())->toBeFalse()
            ->and(DeliveryStatus::Queued->isFailure())->toBeFalse();
    });
});

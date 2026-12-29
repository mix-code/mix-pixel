<?php

use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DispatchReport;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Enums\Driver;

describe('DeliveryResult and DispatchReport', function () {
    it('builds distinct outcome statuses and safe diagnostic arrays', function () {
        $delivered = DeliveryResult::delivered(Driver::Facebook, 'default', 'purchase', 'evt-1', 12.5, 200);
        $queued = DeliveryResult::queued(Driver::TikTok, 'default', 'purchase', 'evt-1');
        $collected = DeliveryResult::collected(Driver::Facebook, 'default', 'purchase', 'evt-1');
        $deferred = DeliveryResult::deferred(Driver::TikTok, 'default', 'purchase', 'evt-1');
        $skipped = DeliveryResult::skipped(Driver::TikTok, 'default', 'purchase', 'evt-1', DeliveryMethod::Server, 'Disabled');
        $failed = DeliveryResult::failed(Driver::Facebook, 'default', 'purchase', 'evt-1', DeliveryMethod::Server, 'Timeout', 'timeout', true);
        $unsupported = DeliveryResult::unsupported(Driver::TikTok, 'default', 'purchase', 'evt-1', DeliveryMethod::Server, 'Unsupported source');
        $invalid = DeliveryResult::invalidConfiguration(Driver::Facebook, 'default', 'purchase', 'evt-1', DeliveryMethod::Server, 'Missing pixel');

        expect($delivered->status)->toBe(DeliveryStatus::Delivered)
            ->and($queued->status)->toBe(DeliveryStatus::Queued)
            ->and($collected->status)->toBe(DeliveryStatus::Collected)
            ->and($deferred->status)->toBe(DeliveryStatus::Deferred)
            ->and($skipped->status)->toBe(DeliveryStatus::Skipped)
            ->and($failed->status)->toBe(DeliveryStatus::Failed)
            ->and($failed->isTransient)->toBeTrue()
            ->and($unsupported->status)->toBe(DeliveryStatus::Unsupported)
            ->and($invalid->status)->toBe(DeliveryStatus::InvalidConfiguration);

        $diagnostic = $delivered->toDiagnosticArray();

        expect($diagnostic)->toHaveKeys([
            'driver',
            'destination',
            'event_name',
            'event_id',
            'method',
            'status',
            'error_code',
            'message',
            'is_transient',
            'http_status',
            'duration_ms',
        ]);
    });

    it('filters and summarizes DispatchReport accurately', function () {
        $report = new DispatchReport('evt-1', 'purchase', [
            DeliveryResult::collected(Driver::Facebook, 'default', 'purchase', 'evt-1'),
            DeliveryResult::failed(Driver::TikTok, 'default', 'purchase', 'evt-1', DeliveryMethod::Server, 'HTTP 500', 'http_error', true, 25.0, 500),
        ]);

        expect($report->forDriver(Driver::Facebook))->toHaveCount(1)
            ->and($report->forDriver(Driver::TikTok))->toHaveCount(1)
            ->and($report->forMethod(DeliveryMethod::Browser))->toHaveCount(1)
            ->and($report->forMethod(DeliveryMethod::Server))->toHaveCount(1)
            ->and($report->hasFailures())->toBeTrue()
            ->and($report->allSucceeded())->toBeFalse()
            ->and($report->isSuccessful())->toBeFalse()
            ->and($report->toDiagnosticArray()['has_failures'])->toBeTrue();

        $clean = new DispatchReport('evt-2', 'purchase', [
            DeliveryResult::delivered(Driver::Facebook, 'default', 'purchase', 'evt-2'),
            DeliveryResult::queued(Driver::TikTok, 'default', 'purchase', 'evt-2'),
        ]);

        expect($clean->hasFailures())->toBeFalse()
            ->and($clean->allSucceeded())->toBeTrue()
            ->and($clean->isSuccessful())->toBeTrue();
    });
});

<?php

namespace MixCode\MixPixel\Core\Enums;

enum DeliveryStatus: string
{
    case Delivered = 'delivered';
    case Collected = 'collected';
    case Deferred = 'deferred';
    case Queued = 'queued';
    case Skipped = 'skipped';
    case Failed = 'failed';
    case Unsupported = 'unsupported';
    case InvalidConfiguration = 'invalid_configuration';

    public function isSuccessful(): bool
    {
        return match ($this) {
            self::Delivered, self::Collected, self::Deferred, self::Queued => true,
            self::Skipped, self::Failed, self::Unsupported, self::InvalidConfiguration => false,
        };
    }

    public function isFailure(): bool
    {
        return match ($this) {
            self::Failed, self::InvalidConfiguration => true,
            self::Delivered, self::Collected, self::Deferred, self::Queued, self::Skipped, self::Unsupported => false,
        };
    }
}

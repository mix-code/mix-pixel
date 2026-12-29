<?php

namespace MixCode\MixPixel\Testing;

use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DispatchReport;

final readonly class RecordedConversion
{
    public function __construct(
        public ConversionPayload $payload,
        public DispatchReport $report,
        public bool $deferred,
    ) {}
}

<?php

namespace MixCode\MixPixel\Laravel\Events;

use MixCode\MixPixel\Core\Data\DispatchReport;

final readonly class ConversionDispatched
{
    public function __construct(
        public DispatchReport $report,
    ) {}
}

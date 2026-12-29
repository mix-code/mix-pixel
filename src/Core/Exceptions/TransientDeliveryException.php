<?php

namespace MixCode\MixPixel\Core\Exceptions;

use MixCode\MixPixel\Core\Data\DeliveryResult;

class TransientDeliveryException extends MixPixelException
{
    public function __construct(
        public readonly DeliveryResult $result,
    ) {
        parent::__construct($result->message ?? 'Transient server delivery failure.');
    }
}

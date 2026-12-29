<?php

namespace MixCode\MixPixel\Core\Support;

use JsonException;

final class SafeJsonEncoder
{
    private const int FLAGS = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;

    /**
     * Encodes data safely for inline HTML `<script>` embedding.
     *
     * @throws JsonException
     */
    public static function encode(mixed $value): string
    {
        return json_encode($value, self::FLAGS);
    }
}

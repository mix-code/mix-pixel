<?php

namespace MixCode\MixPixel\Core\Data;

use MixCode\MixPixel\Core\Exceptions\InvalidIdentityHashException;

final readonly class IdentityHash
{
    private const string SHA256_HEX_PATTERN = '/^[a-f0-9]{64}$/';

    private function __construct(
        public string $value,
    ) {}

    public static function sha256(string $hash): self
    {
        $normalized = strtolower(trim($hash));

        if (preg_match(self::SHA256_HEX_PATTERN, $normalized) !== 1) {
            throw new InvalidIdentityHashException(
                'IdentityHash requires a valid 64-character hexadecimal SHA-256 digest.'
            );
        }

        return new self($normalized);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}

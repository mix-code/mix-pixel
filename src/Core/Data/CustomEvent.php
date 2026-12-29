<?php

namespace MixCode\MixPixel\Core\Data;

use MixCode\MixPixel\Core\Exceptions\InvalidEventNameException;

final readonly class CustomEvent
{
    private const string PATTERN = '/^[A-Za-z][A-Za-z0-9 _-]{0,49}$/';

    private function __construct(
        public string $name,
    ) {}

    public static function make(string $name): self
    {
        $trimmed = trim($name);

        if ($trimmed === '' || preg_match(self::PATTERN, $trimmed) !== 1) {
            throw new InvalidEventNameException(
                sprintf(
                    'Invalid custom event name [%s]. Names must start with a letter and contain only letters, numbers, spaces, hyphens, or underscores (max 50 characters).',
                    $name,
                )
            );
        }

        return new self($trimmed);
    }

    public function __toString(): string
    {
        return $this->name;
    }
}

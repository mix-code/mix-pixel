<?php

namespace MixCode\MixPixel\Core\Identity;

use MixCode\MixPixel\Core\Data\IdentityHash;

final class IdentityHasher
{
    /**
     * @param  (callable(string): string)|null  $normalizer
     */
    public function hash(string|IdentityHash|null $value, ?callable $normalizer = null): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof IdentityHash) {
            return $value->value;
        }

        $normalized = $normalizer !== null ? $normalizer($value) : self::normalizeText($value);

        if ($normalized === '') {
            return null;
        }

        return hash('sha256', $normalized);
    }

    public function hashEmail(string|IdentityHash|null $email): ?string
    {
        return $this->hash($email, [self::class, 'normalizeEmail']);
    }

    public function hashPhone(string|IdentityHash|null $phone): ?string
    {
        return $this->hash($phone, [self::class, 'normalizePhone']);
    }

    public function hashText(string|IdentityHash|null $value): ?string
    {
        return $this->hash($value, [self::class, 'normalizeText']);
    }

    public function hashPostalCode(string|IdentityHash|null $postalCode): ?string
    {
        return $this->hash($postalCode, [self::class, 'normalizePostalCode']);
    }

    public function hashCountry(string|IdentityHash|null $country): ?string
    {
        return $this->hash($country, [self::class, 'normalizeCountry']);
    }

    public function hashExternalId(string|IdentityHash|null $externalId): ?string
    {
        return $this->hash($externalId, static fn (string $value): string => trim($value));
    }

    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === null || $digits === '') {
            return '';
        }

        return ltrim($digits, '0');
    }

    public static function normalizeText(string $value): string
    {
        $lower = mb_strtolower(trim($value));
        $collapsed = preg_replace('/\s+/u', ' ', $lower);

        return $collapsed ?? $lower;
    }

    public static function normalizePostalCode(string $postalCode): string
    {
        $cleaned = preg_replace('/[\s-]+/', '', strtolower(trim($postalCode)));

        return $cleaned ?? '';
    }

    public static function normalizeCountry(string $country): string
    {
        $cleaned = preg_replace('/[^a-z]/', '', strtolower(trim($country)));

        return $cleaned ?? '';
    }
}

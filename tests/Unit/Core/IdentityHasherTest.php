<?php

use MixCode\MixPixel\Core\Data\IdentityHash;
use MixCode\MixPixel\Core\Identity\IdentityHasher;

describe('IdentityHasher', function () {
    it('normalizes and hashes email, phone, text, postal code, and country', function () {
        $hasher = new IdentityHasher;

        expect($hasher->hashEmail('  USER@Example.COM '))
            ->toBe(hash('sha256', 'user@example.com'))
            ->and($hasher->hashPhone(' +20 (100) 123-4567 '))
            ->toBe(hash('sha256', '201001234567'))
            ->and($hasher->hashPhone('0020 100 123 4567'))
            ->toBe(hash('sha256', '201001234567'))
            ->and($hasher->hashText('  New   York  '))
            ->toBe(hash('sha256', 'new york'))
            ->and($hasher->hashPostalCode(' SW1A - 1AA '))
            ->toBe(hash('sha256', 'sw1a1aa'))
            ->and($hasher->hashCountry(' EG '))
            ->toBe(hash('sha256', 'eg'))
            ->and($hasher->hashExternalId('  user-42 '))
            ->toBe(hash('sha256', 'user-42'));
    });

    it('never double-hashes IdentityHash instances', function () {
        $hasher = new IdentityHasher;
        $digest = hash('sha256', 'already@hashed.example');
        $preHashed = IdentityHash::sha256(strtoupper($digest));

        expect($hasher->hashEmail($preHashed))->toBe($digest)
            ->and($hasher->hashPhone($preHashed))->toBe($digest)
            ->and($hasher->hashText($preHashed))->toBe($digest)
            ->and($hasher->hashPostalCode($preHashed))->toBe($digest)
            ->and($hasher->hashCountry($preHashed))->toBe($digest)
            ->and($hasher->hashExternalId($preHashed))->toBe($digest);
    });

    it('returns null for null, blank, or non-normalizable inputs', function () {
        $hasher = new IdentityHasher;

        expect($hasher->hashEmail(null))->toBeNull()
            ->and($hasher->hashEmail('   '))->toBeNull()
            ->and($hasher->hashPhone('---'))->toBeNull()
            ->and($hasher->hashCountry('1234'))->toBeNull()
            ->and($hasher->hashText(''))->toBeNull();
    });
});

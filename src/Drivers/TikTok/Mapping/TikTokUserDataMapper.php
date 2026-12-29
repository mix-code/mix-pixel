<?php

namespace MixCode\MixPixel\Drivers\TikTok\Mapping;

use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Identity\IdentityHasher;

final class TikTokUserDataMapper
{
    public function __construct(
        private readonly IdentityHasher $hasher,
    ) {}

    /**
     * @return array<string, string>
     */
    public function map(?CustomerData $customer): array
    {
        if ($customer === null) {
            return [];
        }

        $data = [];

        $hashedFields = [
            'email' => $this->hasher->hashEmail($customer->email),
            'phone' => $this->hasher->hashPhone($customer->phone),
            'external_id' => $this->hasher->hashExternalId($customer->externalId),
        ];

        foreach ($hashedFields as $key => $hash) {
            if ($hash !== null) {
                $data[$key] = $hash;
            }
        }

        $plainFields = [
            'ip' => $customer->clientIpAddress,
            'user_agent' => $customer->clientUserAgent,
            'ttp' => $customer->ttp,
            'ttclid' => $customer->ttclid,
        ];

        foreach ($plainFields as $key => $value) {
            if ($value !== null && trim($value) !== '') {
                $data[$key] = trim($value);
            }
        }

        return $data;
    }
}

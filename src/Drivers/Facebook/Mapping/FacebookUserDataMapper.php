<?php

namespace MixCode\MixPixel\Drivers\Facebook\Mapping;

use MixCode\MixPixel\Core\Data\CustomerData;
use MixCode\MixPixel\Core\Identity\IdentityHasher;

final class FacebookUserDataMapper
{
    public function __construct(
        private readonly IdentityHasher $hasher,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function map(?CustomerData $customer): array
    {
        if ($customer === null) {
            return [];
        }

        $data = [];

        $hashedFields = [
            'em' => $this->hasher->hashEmail($customer->email),
            'ph' => $this->hasher->hashPhone($customer->phone),
            'fn' => $this->hasher->hashText($customer->firstName),
            'ln' => $this->hasher->hashText($customer->lastName),
            'ct' => $this->hasher->hashText($customer->city),
            'st' => $this->hasher->hashText($customer->state),
            'zp' => $this->hasher->hashPostalCode($customer->postalCode),
            'country' => $this->hasher->hashCountry($customer->country),
            'external_id' => $this->hasher->hashExternalId($customer->externalId),
        ];

        foreach ($hashedFields as $key => $hash) {
            if ($hash !== null) {
                $data[$key] = [$hash];
            }
        }

        $plainFields = [
            'client_ip_address' => $customer->clientIpAddress,
            'client_user_agent' => $customer->clientUserAgent,
            'fbc' => $customer->fbc,
            'fbp' => $customer->fbp,
        ];

        foreach ($plainFields as $key => $value) {
            if ($value !== null && trim($value) !== '') {
                $data[$key] = trim($value);
            }
        }

        return $data;
    }
}

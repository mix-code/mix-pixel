<?php

namespace MixCode\MixPixel\Core\Data;

final readonly class CustomerData
{
    public function __construct(
        public string|IdentityHash|null $email = null,
        public string|IdentityHash|null $phone = null,
        public string|IdentityHash|null $firstName = null,
        public string|IdentityHash|null $lastName = null,
        public string|IdentityHash|null $city = null,
        public string|IdentityHash|null $state = null,
        public string|IdentityHash|null $postalCode = null,
        public string|IdentityHash|null $country = null,
        public string|IdentityHash|null $externalId = null,
        public ?string $clientIpAddress = null,
        public ?string $clientUserAgent = null,
        public ?string $fbp = null,
        public ?string $fbc = null,
        public ?string $ttp = null,
        public ?string $ttclid = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'email' => self::encodeIdentityField($this->email),
            'phone' => self::encodeIdentityField($this->phone),
            'first_name' => self::encodeIdentityField($this->firstName),
            'last_name' => self::encodeIdentityField($this->lastName),
            'city' => self::encodeIdentityField($this->city),
            'state' => self::encodeIdentityField($this->state),
            'postal_code' => self::encodeIdentityField($this->postalCode),
            'country' => self::encodeIdentityField($this->country),
            'external_id' => self::encodeIdentityField($this->externalId),
            'client_ip_address' => $this->clientIpAddress,
            'client_user_agent' => $this->clientUserAgent,
            'fbp' => $this->fbp,
            'fbc' => $this->fbc,
            'ttp' => $this->ttp,
            'ttclid' => $this->ttclid,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            email: self::decodeIdentityField($data['email'] ?? null),
            phone: self::decodeIdentityField($data['phone'] ?? null),
            firstName: self::decodeIdentityField($data['first_name'] ?? null),
            lastName: self::decodeIdentityField($data['last_name'] ?? null),
            city: self::decodeIdentityField($data['city'] ?? null),
            state: self::decodeIdentityField($data['state'] ?? null),
            postalCode: self::decodeIdentityField($data['postal_code'] ?? null),
            country: self::decodeIdentityField($data['country'] ?? null),
            externalId: self::decodeIdentityField($data['external_id'] ?? null),
            clientIpAddress: isset($data['client_ip_address']) ? (string) $data['client_ip_address'] : null,
            clientUserAgent: isset($data['client_user_agent']) ? (string) $data['client_user_agent'] : null,
            fbp: isset($data['fbp']) ? (string) $data['fbp'] : null,
            fbc: isset($data['fbc']) ? (string) $data['fbc'] : null,
            ttp: isset($data['ttp']) ? (string) $data['ttp'] : null,
            ttclid: isset($data['ttclid']) ? (string) $data['ttclid'] : null,
        );
    }

    public function mergeDefaults(self $defaults): self
    {
        return new self(
            email: $this->email ?? $defaults->email,
            phone: $this->phone ?? $defaults->phone,
            firstName: $this->firstName ?? $defaults->firstName,
            lastName: $this->lastName ?? $defaults->lastName,
            city: $this->city ?? $defaults->city,
            state: $this->state ?? $defaults->state,
            postalCode: $this->postalCode ?? $defaults->postalCode,
            country: $this->country ?? $defaults->country,
            externalId: $this->externalId ?? $defaults->externalId,
            clientIpAddress: $this->clientIpAddress ?? $defaults->clientIpAddress,
            clientUserAgent: $this->clientUserAgent ?? $defaults->clientUserAgent,
            fbp: $this->fbp ?? $defaults->fbp,
            fbc: $this->fbc ?? $defaults->fbc,
            ttp: $this->ttp ?? $defaults->ttp,
            ttclid: $this->ttclid ?? $defaults->ttclid,
        );
    }

    /**
     * Safe summary indicating which fields are present without exposing PII values.
     *
     * @return list<string>
     */
    public function redactedSummary(): array
    {
        $present = [];

        foreach ($this->toArray() as $key => $value) {
            if ($value !== null && $value !== '') {
                $present[] = $key;
            }
        }

        return $present;
    }

    /**
     * @return array{type: 'sha256', value: string}|string|null
     */
    private static function encodeIdentityField(string|IdentityHash|null $value): array|string|null
    {
        if ($value instanceof IdentityHash) {
            return [
                'type' => 'sha256',
                'value' => $value->value,
            ];
        }

        return $value;
    }

    private static function decodeIdentityField(mixed $value): string|IdentityHash|null
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value) && ($value['type'] ?? null) === 'sha256' && isset($value['value'])) {
            return IdentityHash::sha256((string) $value['value']);
        }

        return is_string($value) ? $value : null;
    }
}

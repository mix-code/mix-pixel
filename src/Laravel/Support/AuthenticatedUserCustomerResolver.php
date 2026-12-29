<?php

namespace MixCode\MixPixel\Laravel\Support;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Container\Container;
use MixCode\MixPixel\Core\Contracts\CustomerDataResolver;
use MixCode\MixPixel\Core\Data\CustomerData;

final class AuthenticatedUserCustomerResolver implements CustomerDataResolver
{
    public function __construct(
        private readonly AuthFactory $auth,
        private readonly ConfigRepositoryAdapter $configuration,
        private readonly ?Container $container = null,
    ) {}

    public function resolve(?CustomerData $explicit = null): ?CustomerData
    {
        $config = $this->configuration->identityConfig();

        $email = null;
        $externalId = null;

        if ($config['auto_resolve_authenticated_user']) {
            $user = $this->auth->guard($config['guard'])->user();

            if ($user !== null) {
                $identifier = $user->getAuthIdentifier();
                $externalId = $this->normalizeString($identifier);

                $emailAttribute = $config['email_attribute'];
                $rawEmail = isset($user->{$emailAttribute}) ? $user->{$emailAttribute} : null;
                $email = $this->normalizeString($rawEmail);
            }
        }

        $clientIpAddress = null;
        $clientUserAgent = null;
        $fbp = null;
        $fbc = null;
        $ttp = null;
        $ttclid = null;

        if ($config['auto_resolve_request_context'] && $this->container !== null && $this->container->bound('request')) {
            $request = $this->container->make('request');

            $clientIpAddress = $this->normalizeString($request->ip());
            $clientUserAgent = $this->normalizeString($request->userAgent());
            $fbp = $this->normalizeString($request->cookie('_fbp'));
            $fbc = $this->normalizeString($request->cookie('_fbc'));
            $ttp = $this->normalizeString($request->cookie('_ttp'));
            $ttclid = $this->normalizeString($request->query('ttclid'));
        }

        if (
            $email === null
            && $externalId === null
            && $clientIpAddress === null
            && $clientUserAgent === null
            && $fbp === null
            && $fbc === null
            && $ttp === null
            && $ttclid === null
        ) {
            return $explicit;
        }

        $defaults = new CustomerData(
            email: $email,
            externalId: $externalId,
            clientIpAddress: $clientIpAddress,
            clientUserAgent: $clientUserAgent,
            fbp: $fbp,
            fbc: $fbc,
            ttp: $ttp,
            ttclid: $ttclid,
        );

        return $explicit !== null ? $explicit->mergeDefaults($defaults) : $defaults;
    }

    private function normalizeString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}

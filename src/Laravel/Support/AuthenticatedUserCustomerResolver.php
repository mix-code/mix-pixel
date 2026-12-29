<?php

namespace MixCode\MixPixel\Laravel\Support;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use MixCode\MixPixel\Core\Contracts\CustomerDataResolver;
use MixCode\MixPixel\Core\Data\CustomerData;

final class AuthenticatedUserCustomerResolver implements CustomerDataResolver
{
    public function __construct(
        private readonly AuthFactory $auth,
        private readonly ConfigRepositoryAdapter $configuration,
    ) {}

    public function resolve(?CustomerData $explicit = null): ?CustomerData
    {
        $config = $this->configuration->identityConfig();

        if (! $config['auto_resolve_authenticated_user']) {
            return $explicit;
        }

        $user = $this->auth->guard($config['guard'])->user();

        if ($user === null) {
            return $explicit;
        }

        $identifier = $user->getAuthIdentifier();
        $externalId = is_scalar($identifier) && trim((string) $identifier) !== ''
            ? trim((string) $identifier)
            : null;

        $emailAttribute = $config['email_attribute'];
        $rawEmail = isset($user->{$emailAttribute}) ? $user->{$emailAttribute} : null;
        $email = is_string($rawEmail) && trim($rawEmail) !== ''
            ? trim($rawEmail)
            : null;

        if ($externalId === null && $email === null) {
            return $explicit;
        }

        $defaults = new CustomerData(
            email: $email,
            externalId: $externalId,
        );

        return $explicit !== null ? $explicit->mergeDefaults($defaults) : $defaults;
    }
}

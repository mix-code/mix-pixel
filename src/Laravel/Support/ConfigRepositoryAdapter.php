<?php

namespace MixCode\MixPixel\Laravel\Support;

use Illuminate\Contracts\Config\Repository;
use MixCode\MixPixel\Core\Contracts\ConfigurationSource;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;

final class ConfigRepositoryAdapter implements ConfigurationSource
{
    public function __construct(
        private readonly Repository $config,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) $this->config->get('mix-pixel.enabled', true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rawDefaults(): array
    {
        $defaults = $this->config->get('mix-pixel.defaults', []);

        return is_array($defaults) ? $defaults : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function rawDriverConfig(Driver $driver): array
    {
        $driverConfig = $this->config->get('mix-pixel.drivers.'.$driver->value, []);

        return is_array($driverConfig) ? $driverConfig : [];
    }

    public function isQueueEnabled(): bool
    {
        return (bool) $this->config->get('mix-pixel.queue.enabled', false);
    }

    public function isSyncQueueConnection(?string $connection = null): bool
    {
        $resolvedConnection = $connection ?? $this->config->get('queue.default', 'sync');

        if (! is_string($resolvedConnection) || trim($resolvedConnection) === '') {
            return true;
        }

        return $this->config->get("queue.connections.{$resolvedConnection}.driver") === 'sync';
    }

    /**
     * @return array{enabled: bool, connection: string|null, queue: string|null, tries: int, backoff: list<int>}
     */
    public function queueConfig(): array
    {
        $connection = $this->config->get('mix-pixel.queue.connection');
        $queue = $this->config->get('mix-pixel.queue.queue', 'default');
        $rawBackoff = $this->config->get('mix-pixel.queue.backoff', [10, 60, 300]);

        $backoff = [];

        if (is_array($rawBackoff)) {
            foreach ($rawBackoff as $seconds) {
                if (is_numeric($seconds)) {
                    $backoff[] = max(1, (int) $seconds);
                }
            }
        }

        if ($backoff === []) {
            $backoff = [10, 60, 300];
        }

        return [
            'enabled' => $this->isQueueEnabled(),
            'connection' => is_string($connection) && trim($connection) !== '' ? trim($connection) : null,
            'queue' => is_string($queue) && trim($queue) !== '' ? trim($queue) : null,
            'tries' => max(1, (int) $this->config->get('mix-pixel.queue.tries', 3)),
            'backoff' => $backoff,
        ];
    }

    public function missingSessionBehavior(): string
    {
        $behavior = $this->config->get('mix-pixel.deferred.missing_session', 'skip');

        return is_string($behavior) && $behavior === 'throw' ? 'throw' : 'skip';
    }

    /**
     * @return array{timeout: int, connect_timeout: int}
     */
    public function httpConfig(): array
    {
        return [
            'timeout' => (int) $this->config->get('mix-pixel.http.timeout', 10),
            'connect_timeout' => (int) $this->config->get('mix-pixel.http.connect_timeout', 5),
        ];
    }

    public function deferredSessionKey(): string
    {
        $key = $this->config->get('mix-pixel.deferred.session_key', 'mix_pixel.deferred_events');

        return is_string($key) && trim($key) !== '' ? trim($key) : 'mix_pixel.deferred_events';
    }

    public function deferredMaxEvents(): int
    {
        return max(1, (int) $this->config->get('mix-pixel.deferred.max_events', 50));
    }

    public function isAutoPageViewEnabled(): bool
    {
        return (bool) $this->config->get('mix-pixel.auto_page_view.enabled', true);
    }

    /**
     * @return list<DeliveryMethod>
     */
    public function autoPageViewDeliveryMethods(): array
    {
        $raw = $this->config->get('mix-pixel.auto_page_view.delivery', [
            DeliveryMethod::Browser->value,
            DeliveryMethod::Server->value,
        ]);

        if (! is_array($raw)) {
            return [DeliveryMethod::Browser, DeliveryMethod::Server];
        }

        $methods = [];

        foreach ($raw as $entry) {
            $method = match (true) {
                $entry instanceof DeliveryMethod => $entry,
                is_string($entry) => DeliveryMethod::tryFrom($entry),
                default => null,
            };

            if ($method !== null && ! in_array($method, $methods, true)) {
                $methods[] = $method;
            }
        }

        return $methods;
    }

    /**
     * @return array{auto_resolve_authenticated_user: bool, auto_resolve_request_context: bool, guard: string|null, email_attribute: string}
     */
    public function identityConfig(): array
    {
        $guard = $this->config->get('mix-pixel.identity.guard');
        $emailAttribute = $this->config->get('mix-pixel.identity.email_attribute', 'email');

        return [
            'auto_resolve_authenticated_user' => (bool) $this->config->get('mix-pixel.identity.auto_resolve_authenticated_user', true),
            'auto_resolve_request_context' => (bool) $this->config->get('mix-pixel.identity.auto_resolve_request_context', true),
            'guard' => is_string($guard) && trim($guard) !== '' ? trim($guard) : null,
            'email_attribute' => is_string($emailAttribute) && trim($emailAttribute) !== '' ? trim($emailAttribute) : 'email',
        ];
    }
}

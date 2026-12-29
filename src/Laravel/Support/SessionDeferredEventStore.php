<?php

namespace MixCode\MixPixel\Laravel\Support;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Session\Session;
use MixCode\MixPixel\Core\Contracts\DeferredEventStore;
use MixCode\MixPixel\Core\Data\ConversionPayload;

final class SessionDeferredEventStore implements DeferredEventStore
{
    public function __construct(
        private readonly Container $container,
        private readonly ConfigRepositoryAdapter $configuration,
    ) {}

    public function isAvailable(): bool
    {
        return $this->resolveSession() !== null;
    }

    public function push(ConversionPayload $payload): void
    {
        $session = $this->resolveSession();

        if ($session === null) {
            return;
        }

        $key = $this->configuration->deferredSessionKey();
        $maxEvents = $this->configuration->deferredMaxEvents();

        $existing = $session->get($key, []);
        $events = is_array($existing) ? array_values($existing) : [];

        $events[] = $payload->forDeferredBrowser()->toArray();

        if (count($events) > $maxEvents) {
            $events = array_slice($events, -$maxEvents);
        }

        $session->flash($key, $events);
    }

    /**
     * @return list<ConversionPayload>
     */
    public function consumeAll(): array
    {
        $session = $this->resolveSession();

        if ($session === null) {
            return [];
        }

        $raw = $session->pull($this->configuration->deferredSessionKey(), []);

        return $this->hydrate($raw);
    }

    /**
     * @return list<ConversionPayload>
     */
    public function peek(): array
    {
        $session = $this->resolveSession();

        if ($session === null) {
            return [];
        }

        $raw = $session->get($this->configuration->deferredSessionKey(), []);

        return $this->hydrate($raw);
    }

    /**
     * @return list<ConversionPayload>
     */
    private function hydrate(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $payloads = [];

        foreach ($raw as $entry) {
            if (is_array($entry)) {
                $payloads[] = ConversionPayload::fromArray($entry)->forDeferredBrowser();
            }
        }

        return $payloads;
    }

    private function resolveSession(): ?Session
    {
        if (! $this->container->bound('request')) {
            return null;
        }

        $request = $this->container->make('request');

        if (! $request->hasSession()) {
            return null;
        }

        return $request->session();
    }
}

<?php

namespace MixCode\MixPixel\Drivers\TikTok\Server;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokEventMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokEventSourceMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokPropertiesMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokUserDataMapper;

final class TikTokEventsApiClient
{
    private const string DEFAULT_BASE_URL = 'https://business-api.tiktok.com/open_api';

    private const string DEFAULT_API_VERSION = 'v1.3';

    public function __construct(
        private readonly HttpFactory $http,
        private readonly TikTokEventMapper $eventMapper,
        private readonly TikTokEventSourceMapper $eventSourceMapper,
        private readonly TikTokUserDataMapper $userDataMapper,
        private readonly TikTokPropertiesMapper $propertiesMapper,
    ) {}

    public function send(ConversionPayload $payload, DestinationConfig $destination): DeliveryResult
    {
        if (! $destination->isConfiguredForServer() || $destination->pixelId === null || $destination->accessToken === null) {
            return DeliveryResult::invalidConfiguration(
                driver: Driver::TikTok,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'Missing pixel_id or access_token for TikTok Events API.',
                errorCode: 'missing_credentials',
            );
        }

        if (! $destination->hasValidTestEventsConfig()) {
            return DeliveryResult::invalidConfiguration(
                driver: Driver::TikTok,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'TikTok Test Events is enabled without a valid event_code.',
                errorCode: 'missing_test_event_code',
            );
        }

        $eventSource = $this->eventSourceMapper->map($payload->source);

        if ($eventSource === null) {
            return DeliveryResult::unsupported(
                driver: Driver::TikTok,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: sprintf('Event source [%s] is not supported by TikTok Events API.', $payload->source->value),
                errorCode: 'unsupported_event_source',
            );
        }

        $baseUrl = $destination->baseUrl !== '' ? $destination->baseUrl : self::DEFAULT_BASE_URL;
        $apiVersion = $destination->apiVersion !== '' ? $destination->apiVersion : self::DEFAULT_API_VERSION;
        $endpoint = sprintf('%s/%s/event/track/', rtrim($baseUrl, '/'), $apiVersion);

        $eventData = [
            'event' => $this->eventMapper->map($payload->event),
            'event_time' => $payload->occurredAt->getTimestamp(),
            'event_id' => $payload->eventId,
        ];

        $page = [];

        if ($payload->sourceUrl !== null) {
            $page['url'] = $payload->sourceUrl;
        }

        if ($payload->referrer !== null) {
            $page['referrer'] = $payload->referrer;
        }

        if ($page !== []) {
            $eventData['page'] = $page;
        }

        $user = $this->userDataMapper->map($payload->customer);

        if ($user !== []) {
            $eventData['user'] = $user;
        }

        $properties = $this->propertiesMapper->map($payload);

        if ($properties !== []) {
            $eventData['properties'] = $properties;
        }

        $body = [
            'event_source' => $eventSource,
            'event_source_id' => $destination->pixelId,
            'data' => [$eventData],
        ];

        $testEventCode = $destination->activeTestEventCode();

        if ($testEventCode !== null) {
            $body['test_event_code'] = $testEventCode;
        }

        $startedAt = microtime(true);

        try {
            $response = $this->http
                ->withHeaders(['Access-Token' => $destination->accessToken])
                ->acceptJson()
                ->connectTimeout($destination->connectTimeout)
                ->timeout($destination->timeout)
                ->post($endpoint, $body);
        } catch (ConnectionException) {
            return DeliveryResult::failed(
                driver: Driver::TikTok,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'Connection error contacting TikTok Events API.',
                errorCode: 'connection_error',
                isTransient: true,
                durationMs: $this->elapsedMs($startedAt),
            );
        }

        $durationMs = $this->elapsedMs($startedAt);
        $status = $response->status();
        $json = $response->json();

        if ($response->successful() && is_array($json) && array_key_exists('code', $json) && (int) $json['code'] === 0) {
            return DeliveryResult::delivered(
                driver: Driver::TikTok,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                durationMs: $durationMs,
                httpStatus: $status,
                message: 'Accepted by TikTok Events API.',
            );
        }

        $apiCode = is_array($json) && array_key_exists('code', $json) && is_scalar($json['code'])
            ? (string) $json['code']
            : 'http_'.$status;

        $numericCode = is_array($json) && isset($json['code']) && is_numeric($json['code'])
            ? (int) $json['code']
            : null;

        $rawMessage = is_array($json) && isset($json['message']) && is_string($json['message'])
            ? $json['message']
            : 'TikTok Events API request failed.';

        $safeMessage = str_replace($destination->accessToken, '[redacted]', $rawMessage);
        $isTransient = $status === 429
            || $status >= 500
            || $numericCode === 40100
            || ($numericCode !== null && $numericCode >= 50000);

        return DeliveryResult::failed(
            driver: Driver::TikTok,
            destination: $destination->name,
            eventName: $payload->eventName(),
            eventId: $payload->eventId,
            method: DeliveryMethod::Server,
            message: $safeMessage,
            errorCode: $apiCode,
            isTransient: $isTransient,
            durationMs: $durationMs,
            httpStatus: $status,
        );
    }

    private function elapsedMs(float $startedAt): float
    {
        return round((microtime(true) - $startedAt) * 1000, 2);
    }
}

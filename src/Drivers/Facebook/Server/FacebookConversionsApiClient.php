<?php

namespace MixCode\MixPixel\Drivers\Facebook\Server;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use MixCode\MixPixel\Core\Data\ConversionPayload;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DestinationConfig;
use MixCode\MixPixel\Core\Enums\DeliveryMethod;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookActionSourceMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookCustomDataMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookEventMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookUserDataMapper;

final class FacebookConversionsApiClient
{
    private const string DEFAULT_BASE_URL = 'https://graph.facebook.com';

    private const string DEFAULT_API_VERSION = 'v23.0';

    public function __construct(
        private readonly HttpFactory $http,
        private readonly FacebookEventMapper $eventMapper,
        private readonly FacebookActionSourceMapper $actionSourceMapper,
        private readonly FacebookUserDataMapper $userDataMapper,
        private readonly FacebookCustomDataMapper $customDataMapper,
    ) {}

    public function send(ConversionPayload $payload, DestinationConfig $destination): DeliveryResult
    {
        if (! $destination->isConfiguredForServer() || $destination->pixelId === null || $destination->accessToken === null) {
            return DeliveryResult::invalidConfiguration(
                driver: Driver::Facebook,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'Missing pixel_id or access_token for Facebook Conversions API.',
                errorCode: 'missing_credentials',
            );
        }

        if (! $destination->hasValidTestEventsConfig()) {
            return DeliveryResult::invalidConfiguration(
                driver: Driver::Facebook,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'Facebook Test Events is enabled without a valid event_code.',
                errorCode: 'missing_test_event_code',
            );
        }

        $baseUrl = $destination->baseUrl !== '' ? $destination->baseUrl : self::DEFAULT_BASE_URL;
        $apiVersion = $destination->apiVersion !== '' ? $destination->apiVersion : self::DEFAULT_API_VERSION;
        $endpoint = sprintf('%s/%s/%s/events', rtrim($baseUrl, '/'), $apiVersion, $destination->pixelId);

        $eventData = [
            'event_name' => $this->eventMapper->map($payload->event),
            'event_time' => $payload->occurredAt->getTimestamp(),
            'event_id' => $payload->eventId,
            'action_source' => $this->actionSourceMapper->map($payload->source),
        ];

        if ($payload->sourceUrl !== null) {
            $eventData['event_source_url'] = $payload->sourceUrl;
        }

        $userData = $this->userDataMapper->map($payload->customer);

        if ($userData !== []) {
            $eventData['user_data'] = $userData;
        }

        $customData = $this->customDataMapper->map($payload);

        if ($customData !== []) {
            $eventData['custom_data'] = $customData;
        }

        $body = [
            'data' => [$eventData],
        ];

        $testEventCode = $destination->activeTestEventCode();

        if ($testEventCode !== null) {
            $body['test_event_code'] = $testEventCode;
        }

        $startedAt = microtime(true);

        try {
            $response = $this->http
                ->withToken($destination->accessToken)
                ->acceptJson()
                ->connectTimeout($destination->connectTimeout)
                ->timeout($destination->timeout)
                ->post($endpoint, $body);
        } catch (ConnectionException $exception) {
            return DeliveryResult::failed(
                driver: Driver::Facebook,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                method: DeliveryMethod::Server,
                message: 'Connection error contacting Meta Conversions API.',
                errorCode: 'connection_error',
                isTransient: true,
                durationMs: $this->elapsedMs($startedAt),
            );
        }

        $durationMs = $this->elapsedMs($startedAt);
        $status = $response->status();

        if ($response->successful()) {
            return DeliveryResult::delivered(
                driver: Driver::Facebook,
                destination: $destination->name,
                eventName: $payload->eventName(),
                eventId: $payload->eventId,
                durationMs: $durationMs,
                httpStatus: $status,
                message: 'Accepted by Meta Conversions API.',
            );
        }

        $json = $response->json();
        $error = is_array($json) && is_array($json['error'] ?? null) ? $json['error'] : [];
        $errorCode = isset($error['code']) && is_scalar($error['code']) ? (string) $error['code'] : 'http_'.$status;
        $rawMessage = isset($error['message']) && is_string($error['message']) ? $error['message'] : 'Meta Conversions API request failed.';
        $safeMessage = str_replace($destination->accessToken, '[redacted]', $rawMessage);
        $isTransient = $status === 429 || $status >= 500;

        return DeliveryResult::failed(
            driver: Driver::Facebook,
            destination: $destination->name,
            eventName: $payload->eventName(),
            eventId: $payload->eventId,
            method: DeliveryMethod::Server,
            message: $safeMessage,
            errorCode: $errorCode,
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

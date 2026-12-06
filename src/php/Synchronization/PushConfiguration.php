<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Synchronization;

use VeraTag\ExpressionEngine\Backend\{Backend, Endpoints, HttpResponse, Verb};
use VeraTag\ExpressionEngine\Domain\{DomainError, JsonObject, SiteId};
use VeraTag\ExpressionEngine\Host\NativeContext;
use VeraTag\ExpressionEngine\Persistence\SettingsRepository;

final readonly class PushConfiguration
{
    public function __construct(
        private NativeContext $host,
        private SettingsRepository $settings,
        private Backend $backend,
    ) {
    }

    private function receivingUrl(): string
    {
        return $this->host->origin() . '/veratag/v1/push-api/receive';
    }

    private function emptyStatus(): JsonObject
    {
        return new JsonObject([
            'configured' => false,
            'enabled' => false,
            'endpointUrl' => null,
            'hasCredential' => false,
            'secretStub' => null,
            'lastPushAttemptAt' => null,
            'lastPushAttemptStatus' => null,
            'lastPushAttemptStatusMessage' => null,
            'lastSuccessfulPushAt' => null,
            'lastSuccessfulPushMessage' => null,
            'receivingUrl' => $this->receivingUrl(),
        ]);
    }

    private function decode(HttpResponse $response): JsonObject
    {
        $value = $this->backend->requireSuccess($response)->json();
        $attempt = $value->nullableString('lastPushAttemptStatus');
        if ($attempt !== null && !in_array($attempt, ['SUCCESS', 'FAILURE'], true)) {
            throw new DomainError('veratag_push_api_invalid_backend_response', 'Invalid push attempt status.', 502);
        }
        return new JsonObject([
            'configured' => $value->boolean('configured'),
            'enabled' => $value->boolean('enabled'),
            'endpointUrl' => $value->nullableString('endpointUrl'),
            'hasCredential' => $value->boolean('hasCredential'),
            'secretStub' => $value->nullableString('secretStub'),
            'lastPushAttemptAt' => $value->nullableString('lastPushAttemptAt'),
            'lastPushAttemptStatus' => $attempt,
            'lastPushAttemptStatusMessage' => $value->nullableString('lastPushAttemptStatusMessage'),
            'lastSuccessfulPushAt' => $value->nullableString('lastSuccessfulPushAt'),
            'lastSuccessfulPushMessage' => $value->nullableString('lastSuccessfulPushMessage'),
            'receivingUrl' => $this->receivingUrl(),
        ]);
    }

    public function status(SiteId $site): JsonObject
    {
        $settings = $this->settings->get($site);
        if ($settings->apiKey === '') {
            return $this->emptyStatus();
        }
        return $this->decode($this->backend->send($settings, Verb::GET, Endpoints::push()));
    }

    public function configure(SiteId $site): JsonObject
    {
        $secret = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $result = $this->decode($this->backend->send(
            $this->settings->get($site),
            Verb::PUT,
            Endpoints::push(),
            new JsonObject(['endpointUrl' => $this->receivingUrl(), 'secret' => $secret]),
        ));
        $this->settings->push($site, $secret, $result->boolean('enabled'));
        return $result;
    }

    public function enable(SiteId $site, bool $enabled): JsonObject
    {
        $settings = $this->settings->get($site);
        $result = $this->decode($this->backend->send(
            $settings,
            Verb::PATCH,
            Endpoints::pushEnabled(),
            new JsonObject(['enabled' => $enabled]),
        ));
        $this->settings->push($site, $settings->pushSecret, $result->boolean('enabled'));
        return $result;
    }

    public function remove(SiteId $site): JsonObject
    {
        $response = $this->backend->requireSuccess($this->backend->send(
            $this->settings->get($site),
            Verb::DELETE,
            Endpoints::push(),
        ));
        $result = trim($response->body) === '' ? $this->emptyStatus() : $this->decode($response);
        $this->settings->push($site, '', false);
        return $result;
    }
}

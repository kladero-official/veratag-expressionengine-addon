<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Backend;

use VeraTag\ExpressionEngine\Domain\{Settings,JsonObject};

final readonly class Backend
{
    public function __construct(
        private Client $client,
        private ErrorDescriber $errors,
    ) {
    }

    public function send(Settings $settings, Verb $method, string $path, ?JsonObject $body = null, int $limit = 16777216, int $timeout = 20): HttpResponse
    {
        $request = new HttpRequest($method, $path, $settings->apiKey, $body, $limit, $timeout);
        return $this->client->send($request);
    }

    public function requireSuccess(HttpResponse $response): HttpResponse
    {
        if (!$response->successful()) {
            throw $this->errors->describe($response);
        }
        return $response;
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\ControlPanel;

use VeraTag\ExpressionEngine\Bootstrap\Services;
use VeraTag\ExpressionEngine\Admin\Request;
use VeraTag\ExpressionEngine\Domain\{Endpoint,DomainError};
use VeraTag\ExpressionEngine\Host\Response;

final readonly class Api
{
    public function process(string $endpoint): never
    {
        try {
            $services = new Services();
            $services->host->requireAdmin();
            $token = $_SERVER['HTTP_X_VERATAG_CSRF'] ?? null;
            if (!is_string($token)) {
                throw new DomainError('veratag_forbidden', 'Invalid Control Panel request token.', 403);
            }
            $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
            if ($origin !== null && (!is_string($origin) || $origin !== $services->host->origin())) {
                throw new DomainError('veratag_forbidden', 'Invalid request origin.', 403);
            }
            $services->host->checkCsrf($token);
            $request = Request::fromNative();
            $key = Endpoint::tryFrom($endpoint);
            if ($key === null) {
                throw new DomainError('veratag_route', 'Unknown endpoint.', 404);
            }
            $response = $services->admin->dispatch($services->host->site(), $key, $request);
            $status = $key === Endpoint::PULL_SYNCHRONIZATION_RUN && !$response->boolean('ok') ? 500 : 200;
            Response::json($response, $status);
        } catch (DomainError $error) {
            Response::error($error);
        }
    }
}

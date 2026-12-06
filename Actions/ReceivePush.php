<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Actions;

use ExpressionEngine\Service\Addon\Controllers\Action\AbstractRoute;
use VeraTag\ExpressionEngine\Bootstrap\Services;
use VeraTag\ExpressionEngine\Host\Response;
use VeraTag\ExpressionEngine\Domain\DomainError;

final class ReceivePush extends AbstractRoute
{
    public function process(): never
    {
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? null) !== 'POST') {
                throw new DomainError('veratag_method', 'Method not allowed.', 405);
            }
            $raw = file_get_contents('php://input', false, null, 0, 16777217);
            if ($raw === false || strlen($raw) > 16777216) {
                throw new DomainError('veratag_body', 'Invalid request size.', 413);
            }
            $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            if (!is_string($auth)) {
                throw new DomainError('veratag_push_api_unauthorized', 'Invalid push API credential.', 401);
            }
            $s = new Services();
            $response = $s->push->receive($s->host->site(), $auth, $raw);
            Response::json($response->body, $response->httpStatus);
        } catch (DomainError $error) {
            Response::error($error);
        }
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Extensions;

use ExpressionEngine\Service\Addon\Controllers\Extension\AbstractRoute;
use VeraTag\ExpressionEngine\Actions\ReceivePush;
use VeraTag\ExpressionEngine\Host\NativeContext;

/**
 * Answers the public push address. The host rebuilds the query string from friendly addresses, so a rewrite rule
 * cannot select the action there, and it checks its own form token on every other POST. This hook runs before both.
 */
final class SessionsEnd extends AbstractRoute
{
    public const string PUSH_PATH = '/veratag/v1/push-api/receive';

    public function process(\EE_Session $session): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? null;
        if (($_SERVER['REQUEST_METHOD'] ?? null) !== 'POST' || !is_string($uri)) {
            return;
        }
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || !str_ends_with($path, self::PUSH_PATH)) {
            return;
        }
        $base = parse_url((new NativeContext())->publicBaseUrl(), PHP_URL_PATH);
        if ($path === (is_string($base) ? rtrim($base, '/') : '') . self::PUSH_PATH) {
            (new ReceivePush())->process();
        }
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Backend;

use VeraTag\ExpressionEngine\Domain\DomainError;

final readonly class Endpoints
{
    public static function pull(): string
    {
        return '/cms-integrations/pull-synchronization';
    }
    public static function push(): string
    {
        return '/cms-integrations/push-api';
    }
    public static function pushEnabled(): string
    {
        return self::push() . '/enabled';
    }
    public static function language(): string
    {
        return '/cms-integrations/visitor-disclosure-language-settings';
    }
    public static function renderer(string $version): string
    {
        return '/cms-integrations/render-script?version=' . rawurlencode($version);
    }

    public static function validate(string $path): void
    {
        if (in_array($path, [self::pull(),self::push(),self::pushEnabled(),self::language()], true)) {
            return;
        }
        if (preg_match('/\A\/cms-integrations\/render-script\?version=([A-Za-z0-9_.~%-]+)\z/D', $path) === 1) {
            return;
        }
        throw new DomainError('veratag_transport', 'Backend endpoint is not allowlisted.', 500);
    }
}

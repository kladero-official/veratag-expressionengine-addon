<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Serving;

use VeraTag\ExpressionEngine\Domain\{SiteId,DomainError};
use VeraTag\ExpressionEngine\Host\NativeContext;

final readonly class PageContext
{
    public function __construct(public SiteId $site, public string $origin, public string $url, public string $language, public string $acceptLanguage)
    {
    }

    public static function fromNative(NativeContext $host): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? null;
        $accept = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        if (!is_string($uri) || !str_starts_with($uri, '/') || str_starts_with($uri, '//') || !is_string($accept)) {
            throw new DomainError('veratag_request', 'Invalid public request.');
        }
        return new self($host->site(), $host->origin(), $host->origin() . $uri, $host->siteLanguage(), $accept);
    }

    public function matches(string $reference): bool
    {
        $reference = trim($reference);
        if (str_starts_with($reference, '/') && !str_starts_with($reference, '//')) {
            $reference = $this->origin . $reference;
        }
        $normalized = self::normalize($reference);
        return $normalized !== null && $normalized === self::normalize($this->url);
    }

    private static function normalize(string $url): ?string
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $port = $parts['port'] ?? null;
        if (($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80)) {
            $port = null;
        }
        return $scheme . '://' . $host . ($port === null ? '' : ':' . $port) . rtrim($parts['path'] ?? '/', '/');
    }
}

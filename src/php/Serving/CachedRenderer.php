<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Serving;

final readonly class CachedRenderer
{
    public function __construct(public string $name, public string $version, public string $content, public string $sha256)
    {
    }
}

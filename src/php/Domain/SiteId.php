<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class SiteId
{
    public function __construct(public int $value)
    {
        if ($value < 1) {
            throw new DomainError('veratag_invalid_site', 'Invalid site identifier.', 500);
        }
    }
}

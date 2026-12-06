<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Domain\{SiteId,JobKind};

final readonly class Lease
{
    public function __construct(public SiteId $site, public JobKind $job, public string $token)
    {
    }
}

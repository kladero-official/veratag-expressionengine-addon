<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Serving;

final readonly class ResolvedLanguage
{
    /** @param array<string,string> $slots */
    public function __construct(public string $language, public array $slots)
    {
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Serving;

use VeraTag\ExpressionEngine\Domain\JsonObject;

final readonly class DisclosurePayload
{
    /** @param list<string> $scripts */
    public function __construct(public JsonObject $data, public array $scripts)
    {
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Synchronization;

use VeraTag\ExpressionEngine\Domain\JsonObject;

final readonly class PushResult
{
    public function __construct(public JsonObject $body, public int $httpStatus)
    {
    }
}

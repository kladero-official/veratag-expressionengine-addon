<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Backend;

use VeraTag\ExpressionEngine\Domain\{JsonObject,JsonCodec};

final readonly class HttpResponse
{
    public function __construct(public int $code, public string $status, public string $body, public ?string $errorMessage = null)
    {
    }

    public function successful(): bool
    {
        return $this->code >= 200 && $this->code < 300;
    }

    public function json(): JsonObject
    {
        return JsonCodec::object($this->body);
    }
}

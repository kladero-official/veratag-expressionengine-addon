<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Backend;

use VeraTag\ExpressionEngine\Domain\{JsonObject,DomainError};

final readonly class HttpRequest
{
    public function __construct(public Verb $method, public string $path, public string $key, public ?JsonObject $body = null, public int $maxBytes = 16777216, public int $timeout = 20)
    {
        Endpoints::validate($path);
        if ($key === '' || preg_match('/[\x00-\x20\x7f]/', $key) === 1) {
            throw new DomainError('veratag_missing_key', 'A valid pull synchronization API key is required.');
        }
        if ($maxBytes < 1 || $timeout < 1) {
            throw new DomainError('veratag_transport', 'Invalid request limits.', 500);
        }
    }
}

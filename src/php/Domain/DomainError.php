<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final class DomainError extends \RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $httpStatus = 400,
        public readonly string $source = 'local-plugin',
    ) {
        parent::__construct($message);
    }
}

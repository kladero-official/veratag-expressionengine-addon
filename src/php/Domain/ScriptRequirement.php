<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class ScriptRequirement
{
    public function __construct(
        public string $fileName,
        public string $version,
    ) {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]*(?:\.[A-Za-z0-9_-]+)*\.js\z/D', $fileName) !== 1 || strlen($fileName) > 191 || $version === '' || strlen($version) > 64) {
            throw new DomainError('veratag_invalid_renderer', 'Invalid renderer filename or version.');
        }
        if (preg_match('/\.(?:php[0-9]*|phtml|phar|cgi|pl|asp|aspx|sh)\./i', $fileName) === 1) {
            throw new DomainError('veratag_invalid_renderer', 'Executable filename segment is not allowed.');
        }
    }
}

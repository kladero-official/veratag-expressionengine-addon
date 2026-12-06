<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Host;

use VeraTag\ExpressionEngine\Domain\{JsonObject,DomainError};

final readonly class VerificationFiles
{
    private const string PATTERN = '/\Averatag-verify-([A-Za-z0-9_-]+)\.txt\z/D';

    public function __construct(private NativeContext $host, private Files $files)
    {
    }

    public function state(): JsonObject
    {
        $dir = $this->files->existingDirectory($this->host->publicRoot(), '.well-known');
        $names = $dir === null ? [] : $this->files->matching($dir, self::PATTERN);
        if ($names === []) {
            return new JsonObject(['exists' => false,'token' => '','url' => '']);
        }
        $name = $names[0];
        if (preg_match(self::PATTERN, $name, $matches) !== 1) {
            throw new DomainError('veratag_files', 'Invalid verification filename.', 500);
        }
        return new JsonObject(['exists' => true,'token' => $matches[1],'url' => $this->host->origin() . '/.well-known/' . $name]);
    }

    public function configure(string $token): JsonObject
    {
        $token = trim($token);
        if (strlen($token) > 200 || preg_match('/\A[A-Za-z0-9_-]+\z/D', $token) !== 1) {
            throw new DomainError('veratag_invalid_token', 'Invalid verification token.');
        }
        $current = $this->state();
        if ($current->boolean('exists') && $current->string('token') !== $token) {
            throw new DomainError('veratag_verification_conflict', 'Remove the existing verification file first.', 409);
        }
        $dir = $this->files->ensureDirectory($this->host->publicRoot(), '.well-known');
        $this->files->write($dir, 'veratag-verify-' . $token . '.txt', $token);
        return $this->state();
    }

    public function remove(): JsonObject
    {
        $dir = $this->files->existingDirectory($this->host->publicRoot(), '.well-known');
        if ($dir !== null) {
            foreach ($this->files->matching($dir, self::PATTERN) as $name) {
                $this->files->remove($dir, $name);
            }
        }
        return $this->state();
    }
}

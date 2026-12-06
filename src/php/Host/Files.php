<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Host;

use VeraTag\ExpressionEngine\Domain\DomainError;

final readonly class Files
{
    public function ensureDirectory(string $root, string $relative): string
    {
        $directory = $this->directory($root, $relative, true);
        if ($directory === null) {
            throw new DomainError('veratag_files', 'Cannot create storage directory.', 500);
        }
        return $directory;
    }

    public function existingDirectory(string $root, string $relative): ?string
    {
        return $this->directory($root, $relative, false);
    }

    private function directory(string $root, string $relative, bool $create): ?string
    {
        $base = realpath($root);
        if ($base === false || !is_dir($base)) {
            throw new DomainError('veratag_files', 'Storage root is unavailable.', 500);
        }
        $directory = $base;
        foreach (explode('/', $relative) as $part) {
            if ($part === '' || $part === '.' || $part === '..' || preg_match('/\A[.A-Za-z0-9_-]+\z/D', $part) !== 1) {
                throw new DomainError('veratag_files', 'Unsafe storage directory.', 500);
            }
            $directory .= '/' . $part;
            if (is_link($directory)) {
                throw new DomainError('veratag_files', 'Symbolic link in storage path.', 500);
            }
            if (!is_dir($directory)) {
                if (file_exists($directory)) {
                    throw new DomainError('veratag_files', 'Storage path is not a directory.', 500);
                }
                if (!$create) {
                    return null;
                }
                if (!mkdir($directory, 0755) && !is_dir($directory)) {
                    throw new DomainError('veratag_files', 'Cannot create storage directory.', 500);
                }
                // PHP caches file status: read it again after creating the folder.
                clearstatcache(true, $directory);
                if (is_link($directory)) {
                    throw new DomainError('veratag_files', 'Symbolic link in storage path.', 500);
                }
            }
        }
        return $directory;
    }

    private function filePath(string $directory, string $name): string
    {
        if (
            !is_dir($directory) || is_link($directory) || $name === '' || $name === '.' || $name === '..'
            || str_contains($name, '/') || str_contains($name, '\\') || str_contains($name, "\0")
        ) {
            throw new DomainError('veratag_files', 'Unsafe storage filename.', 500);
        }
        $path = $directory . '/' . $name;
        if (is_link($path) || (file_exists($path) && !is_file($path))) {
            throw new DomainError('veratag_files', 'Unsafe storage file.', 500);
        }
        return $path;
    }

    public function write(string $directory, string $name, string $bytes): void
    {
        $path = $this->filePath($directory, $name);
        $temp = tempnam($directory, '.veratag-');
        if ($temp === false) {
            throw new DomainError('veratag_files', 'Cannot create temporary file.', 500);
        }
        try {
            if (
                dirname($temp) !== $directory || file_put_contents($temp, $bytes, LOCK_EX) !== strlen($bytes)
                || !chmod($temp, 0644) || !rename($temp, $path)
            ) {
                throw new DomainError('veratag_files', 'Cannot publish storage file.', 500);
            }
        } finally {
            if (is_file($temp) && !unlink($temp)) {
                throw new DomainError('veratag_files', 'Cannot remove temporary file.', 500);
            }
        }
    }

    public function remove(string $directory, string $name): void
    {
        $path = $this->filePath($directory, $name);
        if (is_file($path) && !unlink($path)) {
            throw new DomainError('veratag_files', 'Cannot remove storage file.', 500);
        }
    }

    public function probe(string $directory): void
    {
        $name = '.veratag-probe-' . bin2hex(random_bytes(16));
        $content = bin2hex(random_bytes(16));
        try {
            $this->write($directory, $name, $content);
            if (file_get_contents($this->filePath($directory, $name)) !== $content) {
                throw new DomainError('veratag_files', 'Storage read-back failed.', 500);
            }
        } finally {
            $this->remove($directory, $name);
        }
    }

    /** @return list<string> */
    public function matching(string $directory, string $pattern): array
    {
        if (!is_dir($directory) || is_link($directory)) {
            throw new DomainError('veratag_files', 'Unsafe storage directory.', 500);
        }
        $entries = scandir($directory);
        if ($entries === false) {
            throw new DomainError('veratag_files', 'Cannot read storage directory.', 500);
        }
        return array_values(array_filter($entries, static fn (string $name): bool =>
            preg_match($pattern, $name) === 1 && is_file($directory . '/' . $name) && !is_link($directory . '/' . $name)));
    }
}

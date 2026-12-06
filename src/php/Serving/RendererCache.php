<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Serving;

use VeraTag\ExpressionEngine\Host\{NativeContext,Files};
use VeraTag\ExpressionEngine\Persistence\RendererRepository;
use VeraTag\ExpressionEngine\Domain\{SiteId,ScriptRequirement,DomainError};

final readonly class RendererCache
{
    public function __construct(private NativeContext $host, private Files $files, private RendererRepository $repo)
    {
    }

    public function directory(SiteId $site): string
    {
        return $this->files->ensureDirectory($this->host->publicRoot(), 'themes/user/veratag/cache/' . $site->value);
    }

    public function write(SiteId $site, ScriptRequirement $script, string $bytes): CachedRenderer
    {
        if (trim($bytes) === '' || strlen($bytes) > 1048576) {
            throw new DomainError('veratag_renderer', 'Invalid renderer body.', 502);
        }
        $file = new CachedRenderer($script->fileName, $script->version, $bytes, hash('sha256', $bytes));
        $this->files->write($this->directory($site), $script->fileName, $bytes);
        return $file;
    }

    public function valid(SiteId $site, ScriptRequirement $script): bool
    {
        $file = $this->repo->find($site, $script->fileName);
        if ($file === null || $file->version !== $script->version || !hash_equals($file->sha256, hash('sha256', $file->content))) {
            return false;
        }
        $directory = $this->files->existingDirectory($this->host->publicRoot(), 'themes/user/veratag/cache/' . $site->value);
        if ($directory === null) {
            return false;
        }
        $path = $directory . '/' . $script->fileName;
        if (!is_file($path) || is_link($path) || filesize($path) > 1048576) {
            return false;
        }
        $digest = hash_file('sha256', $path);
        return is_string($digest) && hash_equals($file->sha256, $digest);
    }

    public function publicUrl(SiteId $site, ScriptRequirement $script): ?string
    {
        if (!$this->valid($site, $script)) {
            return null;
        }
        return $this->host->origin() . '/themes/user/veratag/cache/' . $site->value . '/' . rawurlencode($script->fileName) . '?v=' . rawurlencode($script->version);
    }

    public function remove(SiteId $site, string $name): void
    {
        new ScriptRequirement($name, 'cleanup');
        $dir = $this->files->existingDirectory($this->host->publicRoot(), 'themes/user/veratag/cache/' . $site->value);
        if ($dir !== null) {
            $this->files->remove($dir, $name);
        }
    }

    public function removeAll(SiteId $site): void
    {
        $dir = $this->files->existingDirectory($this->host->publicRoot(), 'themes/user/veratag/cache/' . $site->value);
        if ($dir === null) {
            return;
        }
        foreach ($this->files->matching($dir, '/\A[A-Za-z0-9][A-Za-z0-9_.-]*\.js\z/D') as $name) {
            $this->remove($site, $name);
        }
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Host;

use VeraTag\ExpressionEngine\Domain\DomainError;
use VeraTag\ExpressionEngine\Domain\SiteId;

final readonly class NativeContext
{
    public function site(): SiteId
    {
        return new SiteId(Database::integer(ExpressionEngine::configItem('site_id')));
    }

    public function publicBaseUrl(): string
    {
        $url = ExpressionEngine::configItem('site_url');
        if (!is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new DomainError('veratag_host', 'Configure a valid public site URL.', 500);
        }
        $parsed = parse_url($url);
        if (!is_array($parsed) || !isset($parsed['scheme'], $parsed['host']) || !in_array($parsed['scheme'], ['http','https'], true) || isset($parsed['user']) || isset($parsed['pass']) || isset($parsed['query']) || isset($parsed['fragment'])) {
            throw new DomainError('veratag_host', 'Invalid public site URL.', 500);
        }
        return rtrim($url, '/');
    }

    public function origin(): string
    {
        $parts = parse_url($this->publicBaseUrl());
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            throw new DomainError('veratag_host', 'Invalid origin.', 500);
        }
        return strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    public function siteLanguage(): string
    {
        $raw = ExpressionEngine::configItem('deft_lang');
        if (!is_string($raw)) {
            throw new DomainError('veratag_host', 'Site language is not configured.', 500);
        }
        $map = ['english' => 'en','german' => 'de','french' => 'fr','spanish' => 'es','italian' => 'it','dutch' => 'nl','portuguese' => 'pt','bulgarian' => 'bg','croatian' => 'hr','czech' => 'cs','danish' => 'da','estonian' => 'et','finnish' => 'fi','greek' => 'el','hungarian' => 'hu','irish' => 'ga','latvian' => 'lv','lithuanian' => 'lt','maltese' => 'mt','polish' => 'pl','romanian' => 'ro','slovak' => 'sk','slovenian' => 'sl','swedish' => 'sv'];
        $tag = $map[strtolower($raw)] ?? strtolower(str_replace('_', '-', $raw));
        if (preg_match('/\A[a-z]{2,3}(?:-[a-z0-9]{2,8})*\z/D', $tag) !== 1) {
            throw new DomainError('veratag_host', 'Unsupported site language.', 500);
        }
        return $tag;
    }

    public function publicRoot(): string
    {
        $root = realpath(ExpressionEngine::constant('FCPATH'));
        if ($root === false || !is_dir($root)) {
            throw new DomainError('veratag_host', 'Public document root unavailable.', 500);
        }
        return $root;
    }

    public function cpUrl(string $path): string
    {
        $url = ExpressionEngine::controlPanelUrl('addons/settings/veratag/' . $path);
        if (!is_string($url) || $url === '') {
            throw new DomainError('veratag_host', 'Control Panel URL unavailable.', 500);
        }
        return $url;
    }

    public function requireAdmin(): void
    {
        if (ExpressionEngine::permission()->isSuperAdmin() !== true || Database::integer(ExpressionEngine::session()->userdata('member_id')) < 1) {
            throw new DomainError('veratag_forbidden', 'Super Admin access required.', 403);
        }
    }

    public function encryptionKey(): string
    {
        $key = ExpressionEngine::configItem('encryption_key');
        if (!is_string($key) || trim($key) === '') {
            throw new DomainError('veratag_host', 'Installation encryption key is not configured.', 500);
        }
        return $key;
    }

    public function csrfToken(): string
    {
        $this->requireAdmin();
        $session = ExpressionEngine::session()->userdata('session_id');
        if (!is_string($session) || $session === '') {
            throw new DomainError('veratag_forbidden', 'Control Panel session required.', 403);
        }
        return hash_hmac('sha256', 'veratag-cp:' . $session . ':' . intdiv(time(), 900), $this->encryptionKey());
    }

    public function checkCsrf(string $token): void
    {
        if (!hash_equals($this->csrfToken(), $token)) {
            throw new DomainError('veratag_forbidden', 'Invalid Control Panel request token.', 403);
        }
    }

    public function encrypt(string $value): string
    {
        $this->encryptionKey();
        $encrypted = ExpressionEngine::encryption()->encrypt($value);
        if (!is_string($encrypted) || $encrypted === '') {
            throw new DomainError('veratag_storage', 'Cannot encrypt credential.', 500);
        }
        return base64_encode($encrypted);
    }

    public function decrypt(string $value): string
    {
        $this->encryptionKey();
        $raw = base64_decode($value, true);
        if ($raw === false) {
            throw new DomainError('veratag_storage', 'Invalid encrypted credential.', 500);
        }
        $decrypted = ExpressionEngine::encryption()->decrypt($raw);
        if (!is_string($decrypted)) {
            throw new DomainError('veratag_storage', 'Cannot decrypt credential.', 500);
        }
        return $decrypted;
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Host\Database;
use VeraTag\ExpressionEngine\Host\NativeContext;
use VeraTag\ExpressionEngine\Domain\{SiteId,Settings,LanguageSettings,Attempt,JsonCodec,JsonObject,LanguageMode,Language,DomainError};

final readonly class SettingsRepository
{
    public function __construct(private Database $db, private NativeContext $host)
    {
    }

    public function ensure(SiteId $site): void
    {
        $this->db->execute('INSERT IGNORE INTO ' . $this->db->table('settings') . ' (site_id) VALUES (?)', [$site->value]);
    }

    public function get(SiteId $site): Settings
    {
        $rows = $this->db->rows('SELECT * FROM ' . $this->db->table('settings') . ' WHERE site_id = ?', [$site->value]);
        if ($rows === []) {
            return new Settings(
                '',
                '',
                false,
                false,
                null,
                new LanguageSettings(null, null),
                Attempt::initial(),
                null,
            );
        }
        $row = $rows[0];
        $key = Database::nullableText($row, 'pull_key');
        $secret = Database::nullableText($row, 'push_secret');
        $channel = Database::nullableText($row, 'channel_details_json');
        $language = Database::nullableText($row, 'language_json');
        $attempt = Database::nullableText($row, 'latest_pull_json');
        $settings = new LanguageSettings(null, null);
        if ($language !== null) {
            $value = JsonCodec::object($language);
            $mode = LanguageMode::tryFrom($value->string('preferredMode'));
            $fallback = Language::tryFrom($value->string('fallbackLanguageBcp47'));
            if ($mode === null || $fallback === null) {
                throw new DomainError('veratag_storage', 'Invalid stored language settings.', 500);
            }
            $settings = new LanguageSettings($mode, $fallback);
        }
        return new Settings(
            $key === null ? '' : $this->host->decrypt($key),
            $secret === null ? '' : $this->host->decrypt($secret),
            Database::integer($row['push_enabled'] ?? null) === 1,
            Database::integer($row['connected_ever'] ?? null) === 1,
            $channel === null ? null : JsonCodec::object($channel),
            $settings,
            $attempt === null ? Attempt::initial() : Attempt::decode(JsonCodec::object($attempt)),
            Database::nullableText($row, 'last_push_received'),
        );
    }

    public function key(SiteId $site, string $key): void
    {
        $this->ensure($site);
        if ($key !== '') {
            $originHash = hash('sha256', $this->host->origin());
            $rows = $this->db->rows('SELECT site_id FROM ' . $this->db->table('settings') . ' WHERE origin_hash = ? AND site_id <> ?', [$originHash,$site->value]);
            if ($rows !== []) {
                throw new DomainError('veratag_origin_conflict', 'Another site already owns this origin.', 409);
            }
        }
        $this->db->execute('UPDATE ' . $this->db->table('settings') . ' SET pull_key=?, origin_hash=? WHERE site_id=?', [$key === '' ? null : $this->host->encrypt($key),$key === '' ? null : hash('sha256', $this->host->origin()),$site->value]);
    }

    public function attempt(SiteId $site, Attempt $attempt): void
    {
        $this->ensure($site);
        $this->db->execute('UPDATE ' . $this->db->table('settings') . ' SET latest_pull_json=? WHERE site_id=?', [JsonCodec::encode($attempt->json()),$site->value]);
    }

    public function markConnected(SiteId $site): void
    {
        $this->ensure($site);
        $this->db->execute('UPDATE ' . $this->db->table('settings') . ' SET connected_ever=1 WHERE site_id=?', [$site->value]);
    }

    public function channel(SiteId $site, JsonObject $channel, LanguageSettings $language): void
    {
        $this->ensure($site);
        $this->db->execute('UPDATE ' . $this->db->table('settings') . ' SET channel_details_json=?, language_json=?, connected_ever=1 WHERE site_id=?', [JsonCodec::encode($channel),JsonCodec::encode($language->json()),$site->value]);
    }

    public function language(SiteId $site, LanguageSettings $language): void
    {
        $this->ensure($site);
        $this->db->execute('UPDATE ' . $this->db->table('settings') . ' SET language_json=? WHERE site_id=?', [JsonCodec::encode($language->json()),$site->value]);
    }

    public function push(SiteId $site, string $secret, bool $enabled): void
    {
        $this->ensure($site);
        $this->db->execute('UPDATE ' . $this->db->table('settings') . ' SET push_secret=?, push_enabled=? WHERE site_id=?', [$secret === '' ? null : $this->host->encrypt($secret),$enabled,$site->value]);
    }

}

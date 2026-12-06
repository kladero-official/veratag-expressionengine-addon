<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Host\Database;
use VeraTag\ExpressionEngine\Domain\{SiteId,ScriptRequirement,JsonObject,JsonList};
use VeraTag\ExpressionEngine\Serving\CachedRenderer;

final readonly class RendererRepository
{
    public function __construct(private Database $db)
    {
    }

    public function find(SiteId $site, string $name): ?CachedRenderer
    {
        $rows = $this->db->rows('SELECT * FROM ' . $this->db->table('render_scripts') . ' WHERE site_id=? AND file_name=?', [$site->value,$name]);
        if ($rows === []) {
            return null;
        }$r = $rows[0];
        return new CachedRenderer($name, Database::text($r, 'script_version'), Database::text($r, 'script_content'), Database::text($r, 'sha256'));
    }

    public function store(SiteId $site, CachedRenderer $file): void
    {
        $this->db->execute('INSERT INTO ' . $this->db->table('render_scripts') . ' (site_id,file_name,script_version,script_content,downloaded_at,sha256) VALUES (?,?,?,?,UTC_TIMESTAMP(),?) ON DUPLICATE KEY UPDATE script_version=VALUES(script_version),script_content=VALUES(script_content),downloaded_at=VALUES(downloaded_at),sha256=VALUES(sha256)', [$site->value,$file->name,$file->version,$file->content,$file->sha256]);
    }

    public function status(SiteId $site, ScriptRequirement $script, bool $ok, int $code, string $status, string $source, ?string $message, bool $called): void
    {
        $this->db->execute('INSERT INTO ' . $this->db->table('render_status') . ' (site_id,file_name,required_version,ok,http_response_code,http_status_text,status_source,message,last_fetch_at,http_call_made) VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),?) ON DUPLICATE KEY UPDATE required_version=VALUES(required_version),ok=VALUES(ok),http_response_code=VALUES(http_response_code),http_status_text=VALUES(http_status_text),status_source=VALUES(status_source),message=VALUES(message),last_fetch_at=VALUES(last_fetch_at),http_call_made=VALUES(http_call_made)', [$site->value,$script->fileName,$script->version,$ok,$code,$status,$source,$message,$called]);
    }

    public function statuses(SiteId $site): JsonList
    {
        $result = [];
        $status = $this->db->table('render_status');
        $scripts = $this->db->table('render_scripts');
        foreach ($this->db->rows("SELECT s.*,r.script_version AS cached_version FROM $status s LEFT JOIN $scripts r ON r.site_id=s.site_id AND r.file_name=s.file_name WHERE s.site_id=? ORDER BY s.file_name", [$site->value]) as $r) {
            $result[] = new JsonObject(['fileName' => Database::text($r, 'file_name'),'requiredVersion' => Database::text($r, 'required_version'),'cachedVersion' => Database::nullableText($r, 'cached_version'),'lastFetchOk' => Database::integer($r['ok'] ?? null) === 1,'lastFetchErrorMessage' => Database::nullableText($r, 'message'),'lastFetchAt' => Database::text($r, 'last_fetch_at')]);
        }
        return new JsonList($result);
    }

    /** @return list<string> */
    public function names(SiteId $site): array
    {
        $rows = $this->db->rows('SELECT file_name FROM ' . $this->db->table('render_status') . ' WHERE site_id=? UNION SELECT file_name FROM ' . $this->db->table('render_scripts') . ' WHERE site_id=?', [$site->value,$site->value]);
        return array_map(static fn(array $r): string=>Database::text($r, 'file_name'), $rows);
    }

    public function delete(SiteId $site, string $name): void
    {
        foreach (['render_status','render_scripts'] as $table) {
            $this->db->execute('DELETE FROM ' . $this->db->table($table) . ' WHERE site_id=? AND file_name=?', [$site->value,$name]);
        }
    }
}

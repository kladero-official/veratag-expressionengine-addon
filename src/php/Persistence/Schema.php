<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Host\Database;

final readonly class Schema
{
    /** @return array<string,string> */
    public static function definitions(): array
    {
        return [
            'settings' => 'site_id INT UNSIGNED PRIMARY KEY, pull_key TEXT NULL, push_secret TEXT NULL, channel_details_json LONGTEXT NULL, language_json LONGTEXT NULL, latest_pull_json LONGTEXT NULL, connected_ever TINYINT(1) NOT NULL DEFAULT 0, push_enabled TINYINT(1) NOT NULL DEFAULT 0, last_push_received DATETIME NULL, origin_hash CHAR(64) NULL, UNIQUE KEY origin_unique (origin_hash)',
            'jobs' => 'site_id INT UNSIGNED NOT NULL, job VARCHAR(32) NOT NULL, due_at DATETIME NOT NULL, lease_token VARCHAR(64) NULL, lease_until DATETIME NULL, last_tick DATETIME NULL, PRIMARY KEY (site_id,job)',
            'batches' => 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, site_id INT UNSIGNED NOT NULL, fetched_at DATETIME NOT NULL, received_content_count INT UNSIGNED NOT NULL, payload_hash CHAR(64) NULL, KEY site_batch (site_id,id)',
            'pages' => 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, site_id INT UNSIGNED NOT NULL, batch_id BIGINT UNSIGNED NOT NULL, page_url VARCHAR(767) NOT NULL, url_hash CHAR(64) NOT NULL, UNIQUE KEY site_url (site_id,url_hash), KEY site_batch (site_id,batch_id)',
            'content_items' => 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, site_id INT UNSIGNED NOT NULL, page_id BIGINT UNSIGNED NOT NULL, content_id VARCHAR(191) NOT NULL, content_type VARCHAR(64) NOT NULL, content_html_tag VARCHAR(64) NOT NULL, content_display LONGTEXT NOT NULL, is_disclosed TINYINT(1) NULL, disclosure_type VARCHAR(191) NULL, configuration_ref VARCHAR(191) NULL, own_issues LONGTEXT NOT NULL, UNIQUE KEY site_page_content (site_id,page_id,content_id), KEY site_config (site_id,configuration_ref), KEY site_page (site_id,page_id)',
            'issues' => 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, site_id INT UNSIGNED NOT NULL, content_item_id BIGINT UNSIGNED NOT NULL, backend_id BIGINT NULL, reason VARCHAR(191) NOT NULL, impact VARCHAR(32) NOT NULL, message LONGTEXT NOT NULL, detected_at DATETIME NULL, KEY site_item_impact (site_id,content_item_id,impact)',
            'configurations' => 'site_id INT UNSIGNED NOT NULL, ref VARCHAR(191) NOT NULL, name VARCHAR(191) NOT NULL, placement_refs LONGTEXT NOT NULL, slots LONGTEXT NOT NULL, issues LONGTEXT NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (site_id,ref)',
            'placements' => 'site_id INT UNSIGNED NOT NULL, ref VARCHAR(191) NOT NULL, name VARCHAR(191) NOT NULL, schema_name VARCHAR(191) NOT NULL, schema_version VARCHAR(64) NOT NULL, render_script_file_name VARCHAR(191) NOT NULL, render_script_version VARCHAR(64) NOT NULL, raw_params LONGTEXT NOT NULL, slot_bindings LONGTEXT NOT NULL, issues LONGTEXT NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (site_id,ref)',
            'text_templates' => 'site_id INT UNSIGNED NOT NULL, ref VARCHAR(191) NOT NULL, name VARCHAR(191) NOT NULL, texts LONGTEXT NOT NULL, issues LONGTEXT NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (site_id,ref)',
            'render_scripts' => 'site_id INT UNSIGNED NOT NULL, file_name VARCHAR(191) NOT NULL, script_version VARCHAR(64) NOT NULL, script_content LONGTEXT NOT NULL, downloaded_at DATETIME NOT NULL, sha256 CHAR(64) NOT NULL, PRIMARY KEY(site_id,file_name)',
            'render_status' => 'site_id INT UNSIGNED NOT NULL, file_name VARCHAR(191) NOT NULL, required_version VARCHAR(64) NOT NULL, ok TINYINT(1) NOT NULL, http_response_code INT NOT NULL, http_status_text VARCHAR(191) NOT NULL, status_source VARCHAR(64) NOT NULL, message TEXT NULL, last_fetch_at DATETIME NOT NULL, http_call_made TINYINT(1) NOT NULL, PRIMARY KEY(site_id,file_name)',
            'push_log' => 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, site_id INT UNSIGNED NOT NULL, received_at DATETIME NOT NULL, instruction VARCHAR(64) NOT NULL, ref_value VARCHAR(191) NULL, applied_successfully TINYINT(1) NOT NULL, error_message TEXT NULL, KEY site_log (site_id,id)',
        ];
    }

    public function create(Database $db): void
    {
        foreach (self::definitions() as $name => $definition) {
            $db->execute('CREATE TABLE IF NOT EXISTS ' . $db->table($name) . ' (' . $definition . ') ENGINE=InnoDB');
            // The host forces its own collation onto CREATE TABLE; keys and references here compare byte for byte.
            $db->execute('ALTER TABLE ' . $db->table($name) . ' CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_bin');
        }
    }

    public function drop(Database $db): void
    {
        foreach (array_reverse(array_keys(self::definitions())) as $name) {
            $db->execute('DROP TABLE IF EXISTS ' . $db->table($name));
        }
    }
}

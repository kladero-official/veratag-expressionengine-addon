<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Host\Database;
use VeraTag\ExpressionEngine\Domain\{SiteId,JsonCodec,JsonObject,Configuration,Placement,TextTemplate};

final readonly class DictionaryRepository
{
    public function __construct(private Database $db)
    {
    }

    public function upsertConfiguration(SiteId $site, string $ref, Configuration $entry): void
    {
        $this->db->execute('INSERT INTO ' . $this->db->table('configurations') . ' (site_id,ref,name,placement_refs,slots,issues,updated_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE name=VALUES(name),placement_refs=VALUES(placement_refs),slots=VALUES(slots),issues=VALUES(issues),updated_at=VALUES(updated_at)', [$site->value,$ref,$entry->name,JsonCodec::encode($entry->wire->list('placementRefs')),JsonCodec::encode($entry->wire->object('slots')),JsonCodec::encode($entry->wire->list('issues'))]);
    }

    public function upsertPlacement(SiteId $site, string $ref, Placement $entry): void
    {
        $this->db->execute('INSERT INTO ' . $this->db->table('placements') . ' (site_id,ref,name,schema_name,schema_version,render_script_file_name,render_script_version,raw_params,slot_bindings,issues,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE name=VALUES(name),schema_name=VALUES(schema_name),schema_version=VALUES(schema_version),render_script_file_name=VALUES(render_script_file_name),render_script_version=VALUES(render_script_version),raw_params=VALUES(raw_params),slot_bindings=VALUES(slot_bindings),issues=VALUES(issues),updated_at=VALUES(updated_at)', [$site->value,$ref,$entry->name,$entry->schemaName,$entry->schemaVersion,$entry->renderScript->fileName,$entry->renderScript->version,JsonCodec::encode($entry->rawParams),JsonCodec::encode($entry->wire->object('slotBindings')),JsonCodec::encode($entry->wire->list('issues'))]);
    }

    public function upsertTemplate(SiteId $site, string $ref, TextTemplate $entry): void
    {
        $this->db->execute('INSERT INTO ' . $this->db->table('text_templates') . ' (site_id,ref,name,texts,issues,updated_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE name=VALUES(name),texts=VALUES(texts),issues=VALUES(issues),updated_at=VALUES(updated_at)', [$site->value,$ref,$entry->name,JsonCodec::encode($entry->wire->object('texts')),JsonCodec::encode($entry->wire->list('issues'))]);
    }

    public function delete(SiteId $site, DictionaryKind $kind, string $ref): void
    {
        $this->db->execute('DELETE FROM ' . $this->db->table($kind->value) . ' WHERE site_id=? AND ref=?', [$site->value,$ref]);
    }

    public function read(SiteId $site, DictionaryKind $kind): JsonObject
    {
        $result = [];
        foreach ($this->db->rows('SELECT * FROM ' . $this->db->table($kind->value) . ' WHERE site_id=? ORDER BY ref', [$site->value]) as $row) {
            $data = ['name' => Database::text($row, 'name'),'issues' => JsonCodec::decode(Database::text($row, 'issues'))];
            switch ($kind) {
                case DictionaryKind::CONFIGURATIONS:
                    $data['placementRefs'] = JsonCodec::decode(Database::text($row, 'placement_refs'));
                    $data['slots'] = JsonCodec::object(Database::text($row, 'slots'));
                    break;
                case DictionaryKind::PLACEMENTS:
                    $data['schema'] = new JsonObject(['schemaName' => Database::text($row, 'schema_name'),'schemaVersion' => Database::text($row, 'schema_version')]);
                    $data['renderScript'] = new JsonObject(['fileName' => Database::text($row, 'render_script_file_name'),'scriptReleaseVersion' => Database::text($row, 'render_script_version')]);
                    $data['rawParams'] = JsonCodec::object(Database::text($row, 'raw_params'));
                    $data['slotBindings'] = JsonCodec::object(Database::text($row, 'slot_bindings'));
                    break;
                case DictionaryKind::TEXT_TEMPLATES:
                    $data['texts'] = JsonCodec::object(Database::text($row, 'texts'));
                    break;
            }
            $result[Database::text($row, 'ref')] = new JsonObject($data);
        }
        return new JsonObject($result);
    }
}

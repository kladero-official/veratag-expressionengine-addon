<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Host\Database;
use VeraTag\ExpressionEngine\Domain\{SiteId,JsonObject};

final readonly class ReceiptRepository
{
    public function __construct(private Database $db)
    {
    }

    public function append(SiteId $site, string $instruction, ?string $ref, bool $ok, ?string $error): void
    {
        $this->db->execute('INSERT INTO ' . $this->db->table('push_log') . ' (site_id,received_at,instruction,ref_value,applied_successfully,error_message) VALUES (?,UTC_TIMESTAMP(),?,?,?,?)', [$site->value,$instruction,$ref,$ok,$error]);
        $this->db->execute('UPDATE ' . $this->db->table('settings') . ' SET last_push_received=UTC_TIMESTAMP() WHERE site_id=?', [$site->value]);
    }

    public function page(SiteId $site, int $number, int $size): JsonObject
    {
        $table = $this->db->table('push_log');
        $rows = $this->db->rows("SELECT COUNT(*) AS total FROM $table WHERE site_id=?", [$site->value]);
        $total = Database::integer($rows[0]['total'] ?? null);
        $items = [];
        foreach ($this->db->rows("SELECT * FROM $table WHERE site_id=? ORDER BY id DESC LIMIT ? OFFSET ?", [$site->value,$size,($number - 1) * $size]) as $row) {
            $items[] = new JsonObject(['id' => Database::integer($row['id'] ?? null),'receivedAt' => Database::text($row, 'received_at'),'instruction' => Database::text($row, 'instruction'),'ref' => Database::nullableText($row, 'ref_value'),'appliedSuccessfully' => Database::integer($row['applied_successfully'] ?? null) === 1,'errorMessage' => Database::nullableText($row, 'error_message')]);
        }
        return PageResponse::make($items, $total, $number, $size);
    }
}

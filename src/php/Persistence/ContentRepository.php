<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Host\Database;
use VeraTag\ExpressionEngine\Domain\{SiteId,JsonCodec,JsonObject,JsonList,ContentItem,Snapshot,DomainError,SortField};

final readonly class ContentRepository
{
    public function __construct(private Database $db)
    {
    }

    public function upsert(SiteId $site, int $batch, string $url, ContentItem $item): int
    {
        if (strlen($url) > 767) {
            throw new DomainError('veratag_invalid_data', 'Page URL is too long.');
        }
        $hash = hash('sha256', $url);
        $this->db->execute('INSERT IGNORE INTO ' . $this->db->table('pages') . ' (site_id,batch_id,page_url,url_hash) VALUES (?,?,?,?)', [$site->value,$batch,$url,$hash]);
        $rows = $this->db->rows('SELECT id,page_url FROM ' . $this->db->table('pages') . ' WHERE site_id=? AND url_hash=?', [$site->value,$hash]);
        if ($rows === [] || Database::text($rows[0], 'page_url') !== $url) {
            throw new DomainError('veratag_storage', 'Page identity conflict.', 500);
        }
        $page = Database::integer($rows[0]['id'] ?? null);
        $this->db->execute('INSERT INTO ' . $this->db->table('content_items') . ' (site_id,page_id,content_id,content_type,content_html_tag,content_display,is_disclosed,disclosure_type,configuration_ref,own_issues) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE content_type=VALUES(content_type),content_html_tag=VALUES(content_html_tag),content_display=VALUES(content_display),is_disclosed=VALUES(is_disclosed),disclosure_type=VALUES(disclosure_type),configuration_ref=VALUES(configuration_ref),own_issues=VALUES(own_issues)', [$site->value,$page,$item->contentId,$item->contentType,$item->contentHtmlTag,JsonCodec::encode($item->contentDisplay),$item->shouldBeDisclosed === true,$item->disclosureType,$item->configurationRef,JsonCodec::encode($item->wire->list('issues'))]);
        $rows = $this->db->rows('SELECT id FROM ' . $this->db->table('content_items') . ' WHERE site_id=? AND page_id=? AND content_id=?', [$site->value,$page,$item->contentId]);
        return Database::integer($rows[0]['id'] ?? null);
    }

    public function delete(SiteId $site, string $url, string $id): void
    {
        $pages = $this->db->table('pages');
        $items = $this->db->table('content_items');
        $rows = $this->db->rows("SELECT ci.id FROM $items ci JOIN $pages p ON p.id=ci.page_id AND p.site_id=ci.site_id WHERE ci.site_id=? AND p.url_hash=? AND p.page_url=? AND ci.content_id=?", [$site->value,hash('sha256', $url),$url,$id]);
        if ($rows === []) {
            return;
        }
        $item = Database::integer($rows[0]['id'] ?? null);
        $this->db->execute('DELETE FROM ' . $this->db->table('issues') . ' WHERE site_id=? AND content_item_id=?', [$site->value,$item]);
        $this->db->execute("DELETE FROM $items WHERE site_id=? AND id=?", [$site->value,$item]);
    }

    public function pages(SiteId $site, bool $aggregated = false): JsonList
    {
        $pages = [];
        foreach ($this->db->rows('SELECT id,page_url FROM ' . $this->db->table('pages') . ' WHERE site_id=? ORDER BY id', [$site->value]) as $p) {
            $items = [];
            foreach ($this->db->rows('SELECT * FROM ' . $this->db->table('content_items') . ' WHERE site_id=? AND page_id=? ORDER BY id', [$site->value,Database::integer($p['id'] ?? null)]) as $row) {
                $item = $this->wire($row);
                if ($aggregated) {
                    $item = $item->with('issues', $this->aggregatedIssues($site, Database::integer($row['id'] ?? null)))->with('shouldBeDisclosed', $item->nullableString('configurationRef') === null ? null : $item->nullableBoolean('shouldBeDisclosed') === true);
                }
                $items[] = $item;
            }
            $pages[] = new JsonObject(['pageUrl' => Database::text($p, 'page_url'),'content' => new JsonList($items)]);
        }
        return new JsonList($pages);
    }

    /** @param array<string,string|int|float|bool|null> $row */
    private function wire(array $row): JsonObject
    {
        $disclosed = $row['is_disclosed'] ?? null;
        return new JsonObject(['contentId' => Database::text($row, 'content_id'),'contentType' => Database::text($row, 'content_type'),'contentHtmlTag' => Database::text($row, 'content_html_tag'),'contentDisplay' => JsonCodec::decode(Database::text($row, 'content_display')),'disclosureType' => Database::nullableText($row, 'disclosure_type'),'configurationRef' => Database::nullableText($row, 'configuration_ref'),'shouldBeDisclosed' => $disclosed === null ? null : Database::integer($disclosed) === 1,'issues' => JsonCodec::decode(Database::text($row, 'own_issues'))]);
    }

    public function reconcile(SiteId $site, Snapshot $snapshot, IssueAggregator $aggregator): void
    {
        $this->db->execute('DELETE FROM ' . $this->db->table('issues') . ' WHERE site_id=?', [$site->value]);
        foreach ($snapshot->pages as $page) {
            foreach ($page->content as $item) {
                $rows = $this->db->rows('SELECT ci.id FROM ' . $this->db->table('content_items') . ' ci JOIN ' . $this->db->table('pages') . ' p ON p.site_id=ci.site_id AND p.id=ci.page_id WHERE ci.site_id=? AND p.url_hash=? AND p.page_url=? AND ci.content_id=?', [$site->value,hash('sha256', $page->pageUrl),$page->pageUrl,$item->contentId]);
                $id = Database::integer($rows[0]['id'] ?? null);
                foreach ($aggregator->issues($snapshot, $item) as $issue) {
                    $time = $issue->detectedAt === null ? null : (new \DateTimeImmutable($issue->detectedAt))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                    $this->db->execute('INSERT INTO ' . $this->db->table('issues') . ' (site_id,content_item_id,backend_id,reason,impact,message,detected_at) VALUES (?,?,?,?,?,?,?)', [$site->value,$id,$issue->id,$issue->reason,$issue->impact,$issue->message,$time]);
                }
            }
        }
    }

    public function pageUrls(SiteId $site): JsonObject
    {
        $urls = [];
        foreach ($this->db->rows('SELECT p.page_url,COUNT(ci.id) AS content_count FROM ' . $this->db->table('pages') . ' p JOIN ' . $this->db->table('content_items') . ' ci ON ci.site_id=p.site_id AND ci.page_id=p.id WHERE p.site_id=? GROUP BY p.id,p.page_url ORDER BY p.page_url', [$site->value]) as $row) {
            $urls[] = new JsonObject(['pageUrl' => Database::text($row, 'page_url'),'contentCount' => Database::integer($row['content_count'] ?? null)]);
        }
        return new JsonObject(['pageUrls' => new JsonList($urls)]);
    }

    private function aggregatedIssues(SiteId $site, int $id): JsonList
    {
        $issues = [];
        foreach ($this->db->rows('SELECT * FROM ' . $this->db->table('issues') . ' WHERE site_id=? AND content_item_id=? ORDER BY id', [$site->value, $id]) as $row) {
            $issues[] = new JsonObject([
                'id' => Database::integer($row['id'] ?? null),
                'reason' => Database::text($row, 'reason'),
                'impact' => Database::text($row, 'impact'),
                'message' => Database::text($row, 'message'),
                'detectedAt' => Database::nullableText($row, 'detected_at'),
            ]);
        }
        return new JsonList($issues);
    }

    public function page(SiteId $site, ContentQuery $query): JsonObject
    {
        $items = $this->db->table('content_items');
        $pages = $this->db->table('pages');
        $configs = $this->db->table('configurations');
        $issues = $this->db->table('issues');
        $from = " FROM $items ci JOIN $pages p ON p.id=ci.page_id AND p.site_id=ci.site_id LEFT JOIN $configs cfg ON cfg.site_id=ci.site_id AND cfg.ref=ci.configuration_ref";
        $where = ['ci.site_id=?'];
        $params = [$site->value];
        if (trim($query->search) !== '') {
            $term = '%' . strtr(trim($query->search), ['!' => '!!','%' => '!%','_' => '!_']) . '%';
            $where[] = "(ci.content_id LIKE ? ESCAPE '!' OR JSON_UNQUOTE(JSON_EXTRACT(ci.content_display, '$.text')) LIKE ? ESCAPE '!' OR JSON_UNQUOTE(JSON_EXTRACT(ci.content_display, '$.caption')) LIKE ? ESCAPE '!')";
            array_push($params, $term, $term, $term);
        }
        foreach (['ci.content_type' => $query->contentTypes,'ci.disclosure_type' => $query->disclosureTypes,'p.page_url' => $query->pageUrls] as $column => $values) {
            if ($values !== []) {
                $where[] = $column . ' IN (' . implode(',', array_fill(0, count($values), '?')) . ')';
                array_push($params, ...$values);
            }
        }
        if ($query->disclosed !== null) {
            $where[] = 'ci.is_disclosed=?';
            $params[] = $query->disclosed;
        }
        if ($query->issueImpacts !== []) {
            $group = [];
            $impacts = array_values(array_filter($query->issueImpacts, static fn(string $v): bool=>$v !== 'none'));
            if (in_array('none', $query->issueImpacts, true)) {
                $group[] = "NOT EXISTS (SELECT 1 FROM $issues i WHERE i.site_id=ci.site_id AND i.content_item_id=ci.id)";
            }
            if ($impacts !== []) {
                $group[] = "EXISTS (SELECT 1 FROM $issues i WHERE i.site_id=ci.site_id AND i.content_item_id=ci.id AND i.impact IN (" . implode(',', array_fill(0, count($impacts), '?')) . '))';
                array_push($params, ...$impacts);
            }
            $where[] = '(' . implode(' OR ', $group) . ')';
        }
        $clause = ' WHERE ' . implode(' AND ', $where);
        $count = $this->db->rows('SELECT COUNT(*) AS total' . $from . $clause, $params);
        $total = Database::integer($count[0]['total'] ?? null);
        $sort = match ($query->sort) {
            SortField::ADDED_ORDER=>'ci.id',SortField::CONTENT_TYPE=>'ci.content_type',SortField::DISCLOSURE_TYPE=>'ci.disclosure_type',SortField::PAGE_URL=>'p.page_url'
        };
        $offset = ($query->number - 1) * $query->size;
        $rows = $this->db->rows('SELECT ci.*,p.page_url,cfg.name AS configuration_name' . $from . $clause . ' ORDER BY ' . $sort . ' ' . strtoupper($query->direction->value) . ',ci.id ASC LIMIT ? OFFSET ?', [...$params,$query->size,$offset]);
        $content = [];
        foreach ($rows as $row) {
            $item = $this->wire($row);
            $aggregated = $this->aggregatedIssues($site, Database::integer($row['id'] ?? null));
            $content[] = new JsonObject(['id' => $item->string('contentId'),'pageUrl' => Database::text($row, 'page_url'),'contentType' => $item->string('contentType'),'contentHtmlTag' => $item->string('contentHtmlTag'),'contentDisplay' => $item->get('contentDisplay'),'disclosureType' => $item->nullableString('disclosureType'),'configurationRef' => $item->nullableString('configurationRef'),'configurationName' => Database::nullableText($row, 'configuration_name'),'isDisclosed' => $item->nullableString('configurationRef') === null ? null : $item->nullableBoolean('shouldBeDisclosed') === true,'issues' => $aggregated]);
        }
        return PageResponse::make($content, $total, $query->number, $query->size);
    }
}

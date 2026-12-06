<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Host\Database;
use VeraTag\ExpressionEngine\Domain\{SiteId,Snapshot,SnapshotDecoder,JsonObject,JsonCodec,LanguageSettings};

final readonly class SnapshotRepository
{
    public function __construct(private Database $db, private SettingsRepository $settings, private DictionaryRepository $dictionary, private ContentRepository $content, private SnapshotDecoder $decoder, private IssueAggregator $issues, private Transaction $transaction)
    {
    }

    public function read(SiteId $site): ?Snapshot
    {
        $channel = $this->settings->get($site)->channel;
        if ($channel === null) {
            return null;
        }
        return $this->decoder->decode(new JsonObject(['channelDetails' => $channel,'configurations' => $this->dictionary->read($site, DictionaryKind::CONFIGURATIONS),'placements' => $this->dictionary->read($site, DictionaryKind::PLACEMENTS),'textTemplates' => $this->dictionary->read($site, DictionaryKind::TEXT_TEMPLATES),'pages' => $this->content->pages($site)]));
    }

    public function raw(SiteId $site): JsonObject
    {
        $snapshot = $this->read($site);
        $paths = $snapshot?->channelDetails->paths ?? new JsonObject([
            'channelDashboardPath' => '',
            'channelDisclosureConfigurationsPath' => '',
            'channelDisclosureTextTemplatesPath' => '',
            'channelDisclosurePlacementsPath' => '',
            'channelContentManagementPath' => '',
            'channelSettingsPath' => '',
        ]);
        return new JsonObject([
            'channelDetails' => new JsonObject([
                'displayName' => $snapshot?->channelDetails->displayName ?? '',
                'paths' => $paths,
                'pushApiStatus' => null,
            ]),
            'configurations' => $this->dictionary->read($site, DictionaryKind::CONFIGURATIONS),
            'placements' => $this->dictionary->read($site, DictionaryKind::PLACEMENTS),
            'textTemplates' => $this->dictionary->read($site, DictionaryKind::TEXT_TEMPLATES),
            'pages' => $this->content->pages($site, true),
        ]);
    }

    public function replace(SiteId $site, Snapshot $snapshot): int
    {
        return $this->transaction->run(function () use ($site, $snapshot): int {
            $before = $this->read($site);
            foreach (['issues','content_items','pages','batches'] as $name) {
                $this->db->execute('DELETE FROM ' . $this->db->table($name) . ' WHERE site_id=?', [$site->value]);
            }
            $this->db->execute('INSERT INTO ' . $this->db->table('batches') . ' (site_id,fetched_at,received_content_count,payload_hash) VALUES (?,UTC_TIMESTAMP(),?,?)', [$site->value,$snapshot->countRegistered(),hash('sha256', JsonCodec::encode($snapshot->wire))]);
            $batch = $this->db->insertId();
            foreach ($snapshot->textTemplates as $ref => $entry) {
                $this->dictionary->upsertTemplate($site, $ref, $entry);
            }
            foreach ($snapshot->placements as $ref => $entry) {
                $this->dictionary->upsertPlacement($site, $ref, $entry);
            }
            foreach ($snapshot->configurations as $ref => $entry) {
                $this->dictionary->upsertConfiguration($site, $ref, $entry);
            }
            foreach ($snapshot->pages as $page) {
                foreach ($page->content as $item) {
                    $this->content->upsert($site, $batch, $page->pageUrl, $item);
                }
            }
            $this->settings->channel($site, $snapshot->wire->object('channelDetails'), new LanguageSettings($snapshot->channelDetails->mode, $snapshot->channelDetails->fallback));
            $this->collectDetached($site, $before);
            $this->reconcile($site);
            return $batch;
        });
    }

    public function collectDetached(SiteId $site, ?Snapshot $before): void
    {
        $after = $this->read($site);
        if ($before === null || $after === null) {
            return;
        }
        $oldContent = $this->contentReferences($before);
        $newContent = $this->contentReferences($after);
        $remaining = $after->configurations;
        foreach (array_diff_key($oldContent, $newContent) as $ref => $present) {
            if (isset($remaining[$ref])) {
                $this->dictionary->delete($site, DictionaryKind::CONFIGURATIONS, $ref);
                unset($remaining[$ref]);
            }
        }

        // Only collect references detached by this operation, not every unused dictionary entry.
        $detachedPlacements = [];
        $detachedTemplates = [];
        foreach ($before->configurations as $ref => $old) {
            $current = $remaining[$ref] ?? null;
            foreach (array_diff($old->placementRefs, $current === null ? [] : $current->placementRefs) as $placement) {
                $detachedPlacements[$placement] = true;
            }
            foreach (array_diff_key($this->templateReferences($old), $this->templateReferences($current)) as $template => $present) {
                $detachedTemplates[$template] = true;
            }
        }
        // A configuration may have been updated and then collected in this same operation.
        foreach (array_diff_key($after->configurations, $remaining) as $removed) {
            foreach ($removed->placementRefs as $placement) {
                $detachedPlacements[$placement] = true;
            }
            $detachedTemplates += $this->templateReferences($removed);
        }
        foreach ($remaining as $configuration) {
            foreach ($configuration->placementRefs as $placement) {
                unset($detachedPlacements[$placement]);
            }
            $detachedTemplates = array_diff_key($detachedTemplates, $this->templateReferences($configuration));
        }
        foreach (array_keys($detachedPlacements) as $ref) {
            $this->dictionary->delete($site, DictionaryKind::PLACEMENTS, $ref);
        }
        foreach (array_keys($detachedTemplates) as $ref) {
            $this->dictionary->delete($site, DictionaryKind::TEXT_TEMPLATES, $ref);
        }
    }

    /** @return array<string,true> */
    private function contentReferences(Snapshot $snapshot): array
    {
        $refs = [];
        foreach ($snapshot->pages as $page) {
            foreach ($page->content as $item) {
                if ($item->configurationRef !== null) {
                    $refs[$item->configurationRef] = true;
                }
            }
        }
        return $refs;
    }

    /** @return array<string,true> */
    private function templateReferences(?\VeraTag\ExpressionEngine\Domain\Configuration $configuration): array
    {
        $refs = [];
        if ($configuration !== null) {
            foreach ($configuration->slots as $languages) {
                foreach ($languages as $slot) {
                    if ($slot->templateRef !== null) {
                        $refs[$slot->templateRef] = true;
                    }
                }
            }
        }
        return $refs;
    }

    public function reconcile(SiteId $site): void
    {
        $snapshot = $this->read($site);
        if ($snapshot !== null) {
            $this->content->reconcile($site, $snapshot, $this->issues);
        }
    }

    public function latestBatch(SiteId $site): ?JsonObject
    {
        $rows = $this->db->rows('SELECT id,fetched_at,received_content_count FROM ' . $this->db->table('batches') . ' WHERE site_id=? ORDER BY id DESC LIMIT 1', [$site->value]);
        if ($rows === []) {
            return null;
        }
        $r = $rows[0];
        return new JsonObject(['id' => Database::integer($r['id'] ?? null),'fetchedAt' => Database::text($r, 'fetched_at'),'count' => Database::integer($r['received_content_count'] ?? null)]);
    }
}

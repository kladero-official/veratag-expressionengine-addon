<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Serving;

use VeraTag\ExpressionEngine\Domain\{JsonObject,JsonList};
use VeraTag\ExpressionEngine\Persistence\{SnapshotRepository,SettingsRepository};

final readonly class PagePayload
{
    public function __construct(private SnapshotRepository $snapshots, private SettingsRepository $settings, private LanguageResolver $languages, private PlacementResolver $placements, private RendererCache $cache)
    {
    }

    public function build(PageContext $page): ?DisclosurePayload
    {
        $snapshot = $this->snapshots->read($page->site);
        if ($snapshot === null) {
            return null;
        }
        $settings = $this->settings->get($page->site)->language;
        $records = [];
        $scripts = [];
        foreach ($snapshot->pages as $entry) {
            if (!$page->matches($entry->pageUrl)) {
                continue;
            }
            foreach ($entry->content as $item) {
                if ($item->shouldBeDisclosed !== true || $item->configurationRef === null || $item->disclosureType === null || trim($item->disclosureType) === '' || trim($item->contentType) === '' || trim($item->contentHtmlTag) === '') {
                    continue;
                }
                $configuration = $snapshot->configurations[$item->configurationRef] ?? null;
                if ($configuration === null) {
                    continue;
                }
                $language = $this->languages->select($page, $settings, $configuration, $snapshot);
                if ($language === null) {
                    continue;
                }
                $resolved = [];
                foreach ($configuration->placementRefs as $ref) {
                    $placement = $snapshot->placements[$ref] ?? null;
                    if ($placement === null) {
                        continue;
                    }
                    $value = $this->placements->resolve($placement, $language);
                    if ($value === null) {
                        continue;
                    }
                    $resolved[] = $value;
                    $url = $this->cache->publicUrl($page->site, $placement->renderScript);
                    if ($url !== null) {
                        $scripts[$url] = $url;
                    }
                }
                if ($resolved === []) {
                    continue;
                }
                $records[] = new JsonObject(['contentIdentification' => new JsonObject(['contentId' => $item->contentId,'contentType' => $item->contentType,'contentHtmlTag' => $item->contentHtmlTag]),'disclosure' => new JsonObject(['type' => $item->disclosureType,'disclosureInformation' => new JsonObject(['disclosureAcronym' => trim($language->slots['disclosure_acronym']),'disclosureLabel' => trim($language->slots['disclosure_label']),'disclosureGeneralMessage' => trim($language->slots['disclosure_message']),'disclosureLanguage' => $language->language]),'disclosurePlacements' => new JsonList($resolved)])]);
            }
        }
        return $records === [] ? null : new DisclosurePayload(new JsonObject(['site' => $page->origin,'page' => $page->url,'contentRecords' => new JsonList($records)]), array_values($scripts));
    }
}

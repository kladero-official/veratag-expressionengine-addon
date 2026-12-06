<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Domain\{Snapshot,ContentItem,Issue,JsonCodec};

final readonly class IssueAggregator
{
    /** @return list<Issue> */
    public function issues(Snapshot $snapshot, ContentItem $item): array
    {
        $issues = $item->issues;
        $config = $item->configurationRef === null ? null : ($snapshot->configurations[$item->configurationRef] ?? null);
        if ($config !== null) {
            array_push($issues, ...$config->issues);
            foreach ($config->placementRefs as $ref) {
                $placement = $snapshot->placements[$ref] ?? null;
                if ($placement !== null) {
                    array_push($issues, ...$placement->issues);
                }
            }
            foreach ($config->slots as $languages) {
                foreach ($languages as $slot) {
                    $template = $slot->templateRef === null ? null : ($snapshot->textTemplates[$slot->templateRef] ?? null);
                    if ($template !== null) {
                        array_push($issues, ...$template->issues);
                    }
                }
            }
        }
        $unique = [];
        foreach ($issues as $issue) {
            $key = $issue->id === null ? JsonCodec::encode($issue->json()) : 'id:' . $issue->id;
            $unique[$key] = $issue;
        }
        return array_values($unique);
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class Snapshot
{
    /**
     * @param array<string, Configuration> $configurations
     * @param array<string, Placement> $placements
     * @param array<string, TextTemplate> $textTemplates
     * @param list<Page> $pages
     */
    public function __construct(
        public ChannelDetails $channelDetails,
        public array $configurations,
        public array $placements,
        public array $textTemplates,
        public array $pages,
        public JsonObject $wire,
    ) {
    }

    public function countRegistered(): int
    {
        $count = 0;
        foreach ($this->pages as $page) {
            $count += count($page->content);
        }
        return $count;
    }
}

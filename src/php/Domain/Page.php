<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class Page
{
    /**
     * @param list<ContentItem> $content
     */
    public function __construct(
        public string $pageUrl,
        public array $content,
    ) {
    }
}

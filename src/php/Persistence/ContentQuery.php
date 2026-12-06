<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Domain\{SortField,SortDirection};

final readonly class ContentQuery
{
    /** @param list<string> $contentTypes
     * @param list<string> $disclosureTypes
     * @param list<string> $pageUrls
     * @param list<string> $issueImpacts
     */
    public function __construct(public string $search, public array $contentTypes, public array $disclosureTypes, public array $pageUrls, public ?bool $disclosed, public array $issueImpacts, public SortField $sort, public SortDirection $direction, public int $number, public int $size)
    {
    }
}

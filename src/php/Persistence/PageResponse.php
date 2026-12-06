<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Domain\{JsonObject,JsonList};

final readonly class PageResponse
{
    /** @param list<JsonObject> $items */
    public static function make(array $items, int $total, int $number, int $size): JsonObject
    {
        $pages = (int)ceil($total / $size);
        return new JsonObject(['content' => new JsonList($items),'totalPages' => $pages,'totalElements' => $total,'pageNumber' => $number - 1,'pageSize' => $size,'first' => $number === 1,'last' => $number >= $pages,'numberOfElements' => count($items),'empty' => $items === []]);
    }
}

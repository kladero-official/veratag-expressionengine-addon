<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

enum SortDirection: string
{
    case ASC = 'asc';
    case DESC = 'desc';
}

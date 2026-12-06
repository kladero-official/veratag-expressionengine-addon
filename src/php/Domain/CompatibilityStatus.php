<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

enum CompatibilityStatus: string
{
    case OK = 'ok';
    case UPDATE_REQUIRED = 'update_required';
    case DISABLED = 'disabled';
}

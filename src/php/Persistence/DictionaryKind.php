<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

enum DictionaryKind: string
{
    case CONFIGURATIONS = 'configurations';
    case PLACEMENTS = 'placements';
    case TEXT_TEMPLATES = 'text_templates';
}

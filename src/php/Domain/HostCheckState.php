<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

enum HostCheckState: string
{
    case OK = 'ok';
    case WARNING = 'warning';
    case ACTION_REQUIRED = 'action_required';
}

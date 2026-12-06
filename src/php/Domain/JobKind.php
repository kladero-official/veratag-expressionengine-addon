<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

enum JobKind: string
{
    case PULL = 'pull';
    case RENDERER = 'renderer';
}

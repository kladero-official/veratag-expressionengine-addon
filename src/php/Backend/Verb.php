<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Backend;

enum Verb: string
{
    case GET = 'GET';
    case POST = 'POST';
    case PUT = 'PUT';
    case PATCH = 'PATCH';
    case DELETE = 'DELETE';
}

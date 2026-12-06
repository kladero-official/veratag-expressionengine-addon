<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Extensions;

use ExpressionEngine\Service\Addon\Controllers\Extension\AbstractRoute;
use VeraTag\ExpressionEngine\Bootstrap\Services;
use VeraTag\ExpressionEngine\Host\ExpressionEngine;
use VeraTag\ExpressionEngine\Serving\{PageContext,HtmlInjector};
use VeraTag\ExpressionEngine\Domain\DomainError;

final class TemplatePostParse extends AbstractRoute
{
    /**
     * Only full GET HTML pages are eligible.
     *
     * @param array<array-key, mixed> $currentTemplateInfo Host metadata, not used.
     */
    public function process(string $final_template, bool $is_partial, int|string $site_id, array $currentTemplateInfo = []): string
    {
        $previous = ExpressionEngine::extensions()->last_call;
        if (is_string($previous) && $previous !== '') {
            $final_template = $previous;
        }
        if ($is_partial || ExpressionEngine::constant('REQ') !== 'PAGE' || ($_SERVER['REQUEST_METHOD'] ?? null) !== 'GET' || isset($_GET['ACT']) || stripos($final_template, '</head>') === false || stripos($final_template, '</body>') === false) {
            return $final_template;
        }
        try {
            $s = new Services();
            $page = PageContext::fromNative($s->host);
            $data = $s->payload->build($page);
            if ($data === null) {
                return $final_template;
            }header('Cache-Control: private, no-store');
            header('Vary: Accept-Language', false);
            return (new HtmlInjector())->inject($final_template, $data);
        } catch (DomainError $error) {
            error_log('vera[tag]: disclosure delivery failed: ' . $error->errorCode);
            return $final_template;
        }
    }
}

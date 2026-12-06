<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Serving;

use VeraTag\ExpressionEngine\Domain\JsonCodec;

final readonly class HtmlInjector
{
    public function inject(string $html, DisclosurePayload $payload): string
    {
        // Tokenize comments, raw-text elements and tags without changing original HTML bytes.
        $pattern = '~<!--.*?-->|<(script|style|textarea|title)\b[^>]*>.*?</\1\s*>|<(?:(?:"[^"]*")|(?:\'[^\']*\')|[^\'">])*>~is';
        $count = preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE);
        if ($count === false) {
            return $html;
        }
        $head = null;
        $body = null;
        $hasHtml = false;
        $hasHead = false;
        $hasBody = false;
        $closedHtml = false;
        foreach ($matches[0] as [$tag,$offset]) {
            if (preg_match('/^<html(?:\s|>)/i', $tag) === 1) {
                $hasHtml = true;
            }
            if (preg_match('/^<script\b[^>]*\bid\s*=\s*(?:"disclosure-data"|\'disclosure-data\'|disclosure-data(?=\s|>))/i', $tag) === 1) {
                return $html;
            }
            if (preg_match('/^<head(?:\s|>)/i', $tag) === 1) {
                $hasHead = true;
            }
            if (preg_match('/^<body(?:\s|>)/i', $tag) === 1) {
                $hasBody = true;
            }
            if (preg_match('/^<\/head\s*>$/i', $tag) === 1) {
                $head = $offset;
            }
            if (preg_match('/^<\/body\s*>$/i', $tag) === 1) {
                $body = $offset;
            }
            if (preg_match('/^<\/html\s*>$/i', $tag) === 1) {
                $closedHtml = true;
            }
        }
        if (!$hasHtml || !$hasHead || !$hasBody || !$closedHtml || $head === null || $body === null || $head >= $body) {
            return $html;
        }
        $data = '<script type="application/json" id="disclosure-data">' . JsonCodec::encodeForHtml($payload->data) . '</script>';
        $scripts = '';
        foreach ($payload->scripts as $url) {
            $scripts .= '<script src="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"></script>';
        }
        return substr($html, 0, $head) . $data . substr($html, $head, $body - $head) . $scripts . substr($html, $body);
    }
}

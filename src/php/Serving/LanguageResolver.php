<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Serving;

use VeraTag\ExpressionEngine\Domain\{LanguageMode,LanguageSettings,Configuration,Snapshot};

final readonly class LanguageResolver
{
    /** @return list<string> */
    private function candidates(PageContext $page, LanguageMode $mode): array
    {
        if ($mode === LanguageMode::SERVER_PREFERRED) {
            return [$page->language];
        }
        $weighted = [];
        foreach (explode(',', $page->acceptLanguage) as $index => $entry) {
            $parts = explode(';', trim($entry));
            $tag = trim($parts[0]);
            if ($tag === '' || $tag === '*' || preg_match('/\A[A-Za-z]{2,8}(?:[-_][A-Za-z0-9]{1,8})*\z/D', $tag) !== 1) {
                continue;
            }
            $q = 1.0;
            foreach (array_slice($parts, 1) as $param) {
                if (stripos(trim($param), 'q=') !== 0) {
                    continue;
                }if (preg_match('/^q=(0(?:\.[0-9]+)?|1(?:\.0+)?|\.[0-9]+)$/i', trim($param), $m) === 1) {
                    $q = (float)$m[1];
                    break;
                }
            }
            if ($q > 0 && $q <= 1) {
                $weighted[] = ['tag' => str_replace('-', '_', $tag),'q' => $q,'index' => $index];
            }
        }
        usort($weighted, static function (array $a, array $b): int {
            $quality = $b['q'] <=> $a['q'];
            return $quality !== 0 ? $quality : $a['index'] <=> $b['index'];
        });
        return array_values(array_unique(array_column($weighted, 'tag')));
    }

    public function select(PageContext $page, LanguageSettings $settings, Configuration $configuration, Snapshot $snapshot): ?ResolvedLanguage
    {
        if ($settings->mode === null || $settings->fallback === null) {
            return null;
        }
        $available = [];
        foreach ($configuration->slots as $slot => $languages) {
            foreach ($languages as $language => $value) {
                $text = $value->custom;
                if ($text === null && $value->templateRef !== null) {
                    $text = $snapshot->textTemplates[$value->templateRef]->texts[$language] ?? null;
                }
                if ($text !== null && trim($text) !== '') {
                    $available[$language][$slot] = $text;
                }
            }
        }
        ksort($available);
        $usable = [];
        foreach ($available as $language => $slots) {
            if (isset($slots['disclosure_acronym'], $slots['disclosure_label'], $slots['disclosure_message'])) {
                $usable[$language] = new ResolvedLanguage($language, $slots);
            }
        }
        $fallback = $this->matchLanguage($settings->fallback->value, $usable);
        if ($fallback === null) {
            return null;
        }
        foreach ($this->candidates($page, $settings->mode) as $candidate) {
            $match = $this->matchLanguage($candidate, $usable);
            if ($match !== null) {
                return $match;
            }
        }
        return $fallback;
    }

    /** @param array<string,ResolvedLanguage> $usable */
    private function matchLanguage(string $candidate, array $usable): ?ResolvedLanguage
    {
        $candidate = trim($candidate);
        if (isset($usable[$candidate])) {
            return $usable[$candidate];
        }
        $normalize = static fn(string $s): string=>strtolower(str_replace('_', '-', trim($s)));
        $tag = $normalize($candidate);
        $base = explode('-', $tag)[0];
        foreach ($usable as $key => $value) {
            if ($normalize($key) === $tag) {
                return $value;
            }
        }
        if ($tag === $base) {
            return null;
        }
        if (isset($usable[$base])) {
            return $usable[$base];
        }
        foreach ($usable as $key => $value) {
            if ($normalize($key) === $base) {
                return $value;
            }
        }
        foreach ($usable as $key => $value) {
            if (str_starts_with($normalize($key), $base . '-')) {
                return $value;
            }
        }
        return null;
    }
}

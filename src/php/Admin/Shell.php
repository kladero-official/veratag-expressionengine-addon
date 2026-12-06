<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Admin;

use VeraTag\ExpressionEngine\Host\NativeContext;
use VeraTag\ExpressionEngine\Domain\JsonCodec;

final readonly class Shell
{
    public function render(string $page): string
    {
        $host = new NativeContext();
        $config = (new BootstrapConfig($host))->build($page);
        $base = htmlspecialchars($config->string('assetBaseUrl'), ENT_QUOTES, 'UTF-8');
        $navigation = '';
        foreach (['general' => 'General','content' => 'Content','synchronization' => 'Synchronization','settings' => 'Settings'] as $route => $label) {
            $current = $route === $page ? ' aria-current="page" style="font-weight:600;border-bottom:2px solid"' : '';
            $navigation .= '<a href="' . htmlspecialchars($host->cpUrl($route), ENT_QUOTES, 'UTF-8') . '"' . $current . '>' . $label . '</a>';
        }
        return '<nav aria-label="vera[tag]" style="display:flex;gap:1.5rem;margin-bottom:1rem">' . $navigation . '</nav><link rel="stylesheet" href="' . $base . '/admin/veratag-admin-ui.css"><div id="veratag-admin-root"></div><script>window.veratagAdminConfig=' . JsonCodec::encodeForHtml($config) . ';</script><script type="module" src="' . $base . '/admin/veratag-admin-ui.js"></script>';
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Admin;

use VeraTag\ExpressionEngine\Bootstrap\GeneratedBuildConfig;
use VeraTag\ExpressionEngine\Domain\{Endpoint,JsonObject,DomainError};
use VeraTag\ExpressionEngine\Host\ExpressionEngine;
use VeraTag\ExpressionEngine\Host\NativeContext;

final readonly class BootstrapConfig
{
    public function __construct(private NativeContext $host)
    {
    }
    public function build(string $page): JsonObject
    {
        $this->host->requireAdmin();
        $base = $this->host->origin() . '/themes/user/veratag/assets';
        $icons = $base . '/icons/l';
        $urls = [];
        foreach (Endpoint::cases() as $endpoint) {
            $urls[$endpoint->value] = $this->host->cpUrl('api') . (str_contains($this->host->cpUrl('api'), '?') ? '&' : '?') . 'veratag_endpoint=' . rawurlencode($endpoint->value);
        }
        $name = ExpressionEngine::session()->userdata('screen_name');
        if (!is_string($name)) {
            throw new DomainError('veratag_host', 'Missing administrator display name.', 500);
        }
        return new JsonObject(['currentPage' => $page,'channelDashboardUrl' => GeneratedBuildConfig::DASHBOARD_BASE_URL,'currentUserDisplayName' => $name,'formIcons' => new JsonObject(['selectChevron' => $icons . '/chevron-down.svg','server' => $icons . '/server.svg','userRound' => $icons . '/user-round.svg']),'iconsBaseUrl' => $base . '/icons/','restApiBaseUrl' => $this->host->cpUrl('api'),'endpointUrls' => new JsonObject($urls),'authHeaders' => new JsonObject(['X-Veratag-CSRF' => $this->host->csrfToken(),'X-CSRF-TOKEN' => ExpressionEngine::constant('CSRF_TOKEN')]),'cmsDisplayName' => 'ExpressionEngine','artifactKind' => 'add-on','assetBaseUrl' => $base,'userLanguage' => $this->host->siteLanguage(),'settingsPageUrl' => $this->host->cpUrl('settings'),'statusIcons' => new JsonObject(['failure' => $icons . '/circle-x.svg','success' => $icons . '/circle-check-big.svg']),'wordmarkUrl' => $base . '/logos/veratag/vera-tag-wordmark.svg']);
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Admin;

use VeraTag\ExpressionEngine\Domain\{SiteId,JsonObject,DomainError};
use VeraTag\ExpressionEngine\Persistence\SettingsRepository;
use VeraTag\ExpressionEngine\Synchronization\ResetService;
use VeraTag\ExpressionEngine\Backend\{Backend,Verb,Endpoints};

final readonly class ResetController
{
    public function __construct(private SettingsRepository $settings, private Backend $backend, private ResetService $reset)
    {
    }
    public function unregister(SiteId $site, int $timeout = 20): JsonObject
    {
        $s = $this->settings->get($site);
        $warning = null;
        if ($s->apiKey !== '') {
            try {
                $this->backend->requireSuccess($this->backend->send($s, Verb::DELETE, Endpoints::push(), null, 16777216, $timeout));
            } catch (DomainError $error) {
                $warning = $error->getMessage();
            }
        }
        $this->reset->reset($site);
        return new JsonObject(['ok' => true,'backendRemovalWarning' => $warning]);
    }
}

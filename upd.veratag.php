<?php

declare(strict_types=1);

use ExpressionEngine\Service\Addon\Installer;
use VeraTag\ExpressionEngine\Bootstrap\Services;
use VeraTag\ExpressionEngine\Persistence\Schema;
use VeraTag\ExpressionEngine\Domain\DomainError;

final class Veratag_upd extends Installer
{
    /** @var mixed Declared by the host. */
    public $has_cp_backend = 'y';
    /** @var mixed Declared by the host. */
    public $actions = [['method' => 'receive_push','csrf_exempt' => true]];
    /** @var mixed Declared by the host. */
    public $methods = [['hook' => 'template_post_parse','priority' => 100],['hook' => 'cp_custom_menu','priority' => 10],['hook' => 'sessions_end','priority' => 10]];
    public function install(): bool
    {
        $this->requireVersion();
        $result = parent::install();
        $services = new Services();
        $services->settings->ensure($services->host->site());
        $services->jobRepo->ensure($services->host->site());
        return $result;
    }
    /** @param mixed $current Installed version reported by the host. */
    public function update($current = ''): bool
    {
        $this->requireVersion();
        return parent::update($current);
    }
    public function uninstall(): bool
    {
        $services = new Services();
        $result = $services->reset->unregister($services->host->site(), 3);
        if ($result->nullableString('backendRemovalWarning') !== null) {
            error_log('vera[tag]: remote removal not confirmed.');
        }
        return parent::uninstall();
    }
    private function requireVersion(): void
    {
        if (PHP_MAJOR_VERSION !== 8 || PHP_MINOR_VERSION !== 3 || \VeraTag\ExpressionEngine\Host\ExpressionEngine::constant('APP_VER') !== '7.5.28') {
            throw new DomainError('veratag_version', 'vera[tag] requires ExpressionEngine 7.5.28 and PHP 8.3.', 500);
        }
    }
}

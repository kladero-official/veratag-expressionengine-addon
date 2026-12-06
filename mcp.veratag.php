<?php

declare(strict_types=1);

use ExpressionEngine\Service\Addon\Mcp;

final class Veratag_mcp extends Mcp
{
    /** @var string The host resolves this add-on's route classes through its name. */
    protected $addon_name = 'veratag';

    /** @return array<array-key, mixed> */
    public function index(): array
    {
        return $this->page('general');
    }
    /** @return array<array-key, mixed> */
    public function general(): array
    {
        return $this->page('general');
    }
    /** @return array<array-key, mixed> */
    public function content(): array
    {
        return $this->page('content');
    }
    /** @return array<array-key, mixed> */
    public function synchronization(): array
    {
        return $this->page('synchronization');
    }
    /** @return array<array-key, mixed> */
    public function settings(): array
    {
        return $this->page('settings');
    }
    /**
     * @return array<array-key, mixed> The host's view description; its shape is owned by the host.
     */
    private function page(string $domain): array
    {
        $view = $this->route($domain);
        if ($view === null) {
            throw new \VeraTag\ExpressionEngine\Domain\DomainError('veratag_host', 'Control Panel page unavailable.', 500);
        }
        return $view;
    }

    public function api(): never
    {
        $endpoint = $_GET['veratag_endpoint'] ?? null;
        (new \VeraTag\ExpressionEngine\ControlPanel\Api())->process(is_string($endpoint) ? $endpoint : '');
    }
}

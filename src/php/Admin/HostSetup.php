<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Admin;

use VeraTag\ExpressionEngine\Domain\{SiteId,JsonObject,JsonList,DomainError};
use VeraTag\ExpressionEngine\Host\{NativeContext,Files};
use VeraTag\ExpressionEngine\Persistence\JobRepository;
use VeraTag\ExpressionEngine\Serving\RendererCache;

final readonly class HostSetup
{
    public function __construct(
        private NativeContext $host,
        private Files $files,
        private JobRepository $jobs,
        private RendererCache $cache,
    ) {
    }

    public function repair(SiteId $site): JsonObject
    {
        $this->files->ensureDirectory($this->host->publicRoot(), '.well-known');
        $this->cache->directory($site);
        $this->jobs->ensure($site);
        return $this->status($site);
    }

    public function status(SiteId $site): JsonObject
    {
        $checks = [];
        $running = $this->jobs->recentHeartbeat($site);
        $checks[] = $this->check(
            'cron',
            'Scheduled synchronization',
            $running ? 'ok' : 'action_required',
            'Run the vera[tag] CLI command every minute; the add-on performs due work every 45 minutes.'
            . ($running ? ' A recent scheduler heartbeat was recorded.' : ' No recent scheduler heartbeat was recorded.')
        );
        $root = $this->host->publicRoot();
        $checks[] = $this->storageCheck(
            'verification',
            'Verification file directory',
            $root,
            '.well-known',
            'Allow the web process to write .well-known and serve verification text files.'
        );
        $checks[] = $this->storageCheck(
            'renderer',
            'Renderer cache directory',
            $root,
            'themes/user/veratag/cache/' . $site->value,
            'Allow writable JavaScript-only storage; prevent server-side execution.'
        );
        $required = false;
        foreach ($checks as $check) {
            if ($check->string('state') === 'action_required') {
                $required = true;
            }
        }
        return new JsonObject(['title' => 'Add-on setup', 'checks' => new JsonList($checks),
            'actionLabel' => 'Recheck setup', 'actionRequired' => $required]);
    }

    private function storageCheck(string $id, string $label, string $root, string $relative, string $detail): JsonObject
    {
        try {
            $directory = $this->files->existingDirectory($root, $relative);
            if ($directory === null) {
                return $this->check($id, $label, 'action_required', $detail . ' The directory does not exist.');
            }
            $this->files->probe($directory);
            return $this->check($id, $label, 'ok', $detail . ' Local write, read and delete succeeded.');
        } catch (DomainError $error) {
            return $this->check($id, $label, 'action_required', $detail . ' ' . $error->getMessage());
        }
    }

    private function check(string $id, string $label, string $state, string $detail): JsonObject
    {
        return new JsonObject(['id' => $id, 'label' => $label, 'state' => $state, 'detail' => $detail]);
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Synchronization;

use VeraTag\ExpressionEngine\Domain\SiteId;
use VeraTag\ExpressionEngine\Persistence\{Schema,Transaction,SiteLock,SettingsRepository,JobRepository};
use VeraTag\ExpressionEngine\Host\{Database,VerificationFiles};
use VeraTag\ExpressionEngine\Serving\RendererCache;

final readonly class ResetService
{
    public function __construct(private Database $db, private Transaction $transaction, private SiteLock $lock, private SettingsRepository $settings, private JobRepository $jobs, private VerificationFiles $verification, private RendererCache $cache)
    {
    }
    public function reset(SiteId $site): void
    {
        $this->lock->run($site, function () use ($site): void {
            $this->verification->remove();
            $this->cache->removeAll($site);
            $this->transaction->run(function () use ($site): void {
                foreach (array_reverse(array_keys(Schema::definitions())) as $table) {
                    if ($table === 'jobs') {
                        continue;
                    }
                    $this->db->execute('DELETE FROM ' . $this->db->table($table) . ' WHERE site_id=?', [$site->value]);
                }
                $this->settings->ensure($site);
                $this->jobs->resetSchedule($site);
            });
        });
    }
}

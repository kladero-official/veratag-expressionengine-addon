<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Synchronization;

use VeraTag\ExpressionEngine\Domain\{SiteId,JobKind};
use VeraTag\ExpressionEngine\Persistence\{JobRepository,SiteLock};
use VeraTag\ExpressionEngine\Serving\RendererReconciler;

final readonly class Jobs
{
    public function __construct(private JobRepository $repo, private PullService $pull, private RendererReconciler $renderers, private SiteLock $lock)
    {
    }
    /** @return list<string> */
    public function tick(SiteId $site): array
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $messages = [];
        foreach (JobKind::cases() as $kind) {
            $lease = $this->repo->claim($site, $kind, $now);
            if ($lease === null) {
                $messages[] = $kind->value . ': not due';
                continue;
            }
            $messages[] = $kind->value . ': due';
            try {
                if ($kind === JobKind::PULL) {
                    $messages[] = $this->pull->run($site)->string('message');
                } else {
                    $this->lock->run($site, fn()=>$this->renderers->reconcileAll($site));
                }
            } finally {
                $this->repo->complete($lease, new \DateTimeImmutable('+2700 seconds', new \DateTimeZone('UTC')));
            }
        }
        $this->repo->heartbeat($site, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        return $messages;
    }
}

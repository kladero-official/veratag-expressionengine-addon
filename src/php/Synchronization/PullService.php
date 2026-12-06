<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Synchronization;

use VeraTag\ExpressionEngine\Domain\{SiteId,JsonObject,Attempt,StatusSource,DomainError,SnapshotDecoder};
use VeraTag\ExpressionEngine\Persistence\{SettingsRepository,SnapshotRepository,JobRepository,SiteLock};
use VeraTag\ExpressionEngine\Domain\JobKind;
use VeraTag\ExpressionEngine\Backend\{Backend,Verb,Endpoints};
use VeraTag\ExpressionEngine\Serving\RendererReconciler;

final readonly class PullService
{
    public function __construct(private SettingsRepository $settings, private SnapshotRepository $snapshots, private JobRepository $jobs, private SiteLock $lock, private SnapshotDecoder $decoder, private Backend $backend, private RendererReconciler $renderers)
    {
    }

    public function status(SiteId $site): JsonObject
    {
        $attempt = $this->settings->get($site)->attempt;
        $batch = $this->snapshots->latestBatch($site);
        $snapshot = $this->snapshots->read($site);
        return new JsonObject(['entryCount' => $attempt->count,'lastPullSynchronizationStatus' => $attempt->json(),'nextPullSynchronizationAt' => $this->jobs->due($site, JobKind::PULL),'storedContentCount' => $snapshot?->countRegistered() ?? 0,'storedContentSynchronizedAt' => $batch === null ? null : (new \DateTimeImmutable($batch->string('fetchedAt'), new \DateTimeZone('UTC')))->format(DATE_ATOM)]);
    }

    public function run(SiteId $site): JsonObject
    {
        return $this->lock->run($site, function () use ($site): JsonObject {
            $code = 0;
            $status = '';
            $batch = null;
            $count = null;
            $ok = false;
            $source = StatusSource::LOCAL_PLUGIN;
            try {
                $settings = $this->settings->get($site);
                if ($settings->apiKey === '') {
                    throw new DomainError('veratag_no_key', 'No pull synchronization credential configured.');
                }
                $response = $this->backend->send($settings, Verb::GET, Endpoints::pull());
                $code = $response->code;
                $status = $response->status;
                $source = StatusSource::REMOTE_BACKEND_RESPONSE;
                $snapshot = $this->decoder->decode($this->backend->requireSuccess($response)->json());
                $this->settings->markConnected($site);
                $batch = $this->snapshots->replace($site, $snapshot);
                $count = $snapshot->countRegistered();
                $ok = true;
                $message = 'Pull synchronization completed successfully.';
            } catch (DomainError $error) {
                $message = $error->getMessage();
                $source = StatusSource::tryFrom($error->source) ?? StatusSource::LOCAL_PLUGIN;
            }
            $this->settings->attempt($site, new Attempt($code, $status, $message, $ok, $count, $source, gmdate('c')));
            $this->jobs->reschedule($site, JobKind::PULL);
            if ($ok) {
                $this->renderers->reconcileAll($site);
            }
            return $this->status($site)->with('batchId', $batch)->with('message', $message)->with('ok', $ok);
        });
    }
}

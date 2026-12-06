<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Serving;

use VeraTag\ExpressionEngine\Domain\{SiteId,ScriptRequirement,DomainError,JsonObject,JsonList};
use VeraTag\ExpressionEngine\Persistence\{SnapshotRepository,SettingsRepository,RendererRepository};
use VeraTag\ExpressionEngine\Backend\{Backend,Verb,Endpoints};

final readonly class RendererReconciler
{
    public function __construct(private SnapshotRepository $snapshots, private SettingsRepository $settings, private RendererRepository $repo, private RendererCache $cache, private Backend $backend)
    {
    }

    /** @return array{array<string,ScriptRequirement>,array<string,true>} */
    private function requirements(SiteId $site): array
    {
        $snapshot = $this->snapshots->read($site);
        $requirements = [];
        $conflicts = [];
        if ($snapshot !== null) {
            foreach ($snapshot->placements as $placement) {
                $script = $placement->renderScript;
                $existing = $requirements[$script->fileName] ?? null;
                if ($existing !== null && $existing->version !== $script->version) {
                    $conflicts[$script->fileName] = true;
                }
                if ($existing === null) {
                    $requirements[$script->fileName] = $script;
                }
            }
        }
        return [$requirements,$conflicts];
    }

    public function status(SiteId $site): JsonObject
    {
        [$requirements,$conflicts] = $this->requirements($site);
        $stored = [];
        foreach ($this->repo->statuses($site)->values as $entry) {
            if (!$entry instanceof JsonObject) {
                throw new DomainError('veratag_storage', 'Invalid renderer status.', 500);
            }
            $stored[$entry->string('fileName')] = $entry;
        }
        $statuses = [];
        $allOk = true;
        foreach ($requirements as $name => $script) {
            $last = $stored[$name] ?? null;
            $valid = !isset($conflicts[$name]) && $this->cache->valid($site, $script) && ($last === null || $last->boolean('lastFetchOk'));
            $allOk = $allOk && $valid;
            $error = $last?->nullableString('lastFetchErrorMessage');
            if (isset($conflicts[$name])) {
                $error = 'Conflicting renderer versions.';
            } elseif (!$valid && $error === null) {
                $error = 'Required renderer is missing or stale.';
            }
            $statuses[] = new JsonObject(['fileName' => $name,'requiredVersion' => $script->version,'cachedVersion' => $this->repo->find($site, $name)?->version,'lastFetchOk' => $valid,'lastFetchErrorMessage' => $valid ? null : $error,'lastFetchAt' => $last?->nullableString('lastFetchAt')]);
        }
        return new JsonObject(['ok' => $allOk,'message' => $statuses === [] ? 'No render scripts are currently required.' : ($allOk ? 'All required render scripts are cached.' : 'One or more required render scripts are missing or stale.'),'statuses' => new JsonList($statuses)]);
    }

    public function reconcileAll(SiteId $site): void
    {
        [$requirements,$conflicts] = $this->requirements($site);
        foreach ($this->repo->names($site) as $name) {
            if (!isset($requirements[$name])) {
                $this->cache->remove($site, $name);
                $this->repo->delete($site, $name);
            }
        }
        foreach ($requirements as $name => $script) {
            if (isset($conflicts[$name])) {
                $this->cache->remove($site, $name);
                $this->repo->status($site, $script, false, 0, '', 'local-plugin', 'Conflicting renderer versions.', false);
                continue;
            }
            $this->reconcile($site, $script);
        }
    }

    public function reconcile(SiteId $site, ScriptRequirement $script): void
    {
        if ($this->cache->valid($site, $script)) {
            $this->repo->status($site, $script, true, 0, '', 'local-plugin', null, false);
            return;
        }
        $code = 0;
        $status = '';
        $called = false;
        try {
            $settings = $this->settings->get($site);
            $called = true;
            $response = $this->backend->send($settings, Verb::GET, Endpoints::renderer($script->version), null, 1048576);
            $code = $response->code;
            $status = $response->status;
            $this->backend->requireSuccess($response);
            $file = $this->cache->write($site, $script, $response->body);
            $this->repo->store($site, $file);
            $this->repo->status($site, $script, true, $code, $status, 'remote-backend-response', null, $called);
        } catch (DomainError $error) {
            $this->repo->status($site, $script, false, $code, $status, $error->source, $error->getMessage(), $called);
        }
    }
}

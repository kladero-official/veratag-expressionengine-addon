<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Admin;

use VeraTag\ExpressionEngine\Domain\{SiteId,Endpoint,JsonObject,JsonList,DomainError,LanguageSettings,LanguageMode,Language,JobKind,Attempt};
use VeraTag\ExpressionEngine\Bootstrap\GeneratedBuildConfig;
use VeraTag\ExpressionEngine\Backend\{Backend,Verb,Endpoints,Compatibility};
use VeraTag\ExpressionEngine\Host\{NativeContext,VerificationFiles};
use VeraTag\ExpressionEngine\Persistence\{SettingsRepository,SnapshotRepository,ContentRepository,ReceiptRepository,JobRepository,SiteLock};
use VeraTag\ExpressionEngine\Synchronization\{PullService,PushConfiguration};
use VeraTag\ExpressionEngine\Serving\RendererReconciler;

final readonly class Dispatcher
{
    public function __construct(private SettingsRepository $settings, private SnapshotRepository $snapshots, private ContentRepository $content, private ReceiptRepository $receipts, private JobRepository $jobs, private SiteLock $lock, private Backend $backend, private Compatibility $compatibility, private VerificationFiles $verification, private PullService $pull, private PushConfiguration $push, private RendererReconciler $renderers, private HostSetup $setup, private ResetController $reset)
    {
    }
    public function settings(SiteId $site): JsonObject
    {
        $s = $this->settings->get($site);
        $channel = $s->channel;
        $dashboard = '';
        if ($channel !== null) {
            $dashboard = rtrim(GeneratedBuildConfig::DASHBOARD_BASE_URL, '/') . '/' . ltrim($channel->object('paths')->string('channelDashboardPath'), '/');
        }
        $data = ['apiKey' => $s->apiKey,'channelDashboardUrl' => $dashboard,'channelDisplayName' => $channel?->nullableString('displayName') ?? '','channelVisitorDisclosureLanguageSettings' => $s->language->json(),'compatibility' => $this->compatibility->check($s),'hasConnectedSuccessfullyAtLeastOnce' => $s->connectedEver,'hostSetup' => $this->setup->status($site),'lastPullSynchronizationStatus' => $s->attempt->json(),'veratagDashboardBaseUrl' => GeneratedBuildConfig::DASHBOARD_BASE_URL];
        return new JsonObject($data);
    }
    public function dispatch(SiteId $site, Endpoint $endpoint, Request $request): JsonObject
    {
        $method = $request->method;
        $body = $request->body;
        $allowed = match ($endpoint) {
            Endpoint::SETTINGS=>[Verb::GET,Verb::POST],Endpoint::VERIFICATION_FILE=>[Verb::GET,Verb::POST,Verb::DELETE],Endpoint::PUSH_API=>[Verb::GET,Verb::PUT,Verb::DELETE],Endpoint::PUSH_API_ENABLED=>[Verb::PATCH],Endpoint::VISITOR_DISCLOSURE_LANGUAGE_SETTINGS=>[Verb::GET,Verb::PUT],Endpoint::PULL_SYNCHRONIZATION_RUN,Endpoint::RENDER_SCRIPT_SYNC_PULL,Endpoint::UNREGISTER_FROM_CHANNEL,Endpoint::HOST_SETUP=>[Verb::POST],default=>[Verb::GET]
        };
        if (!in_array($method, $allowed, true)) {
            throw new DomainError('veratag_method', 'Method not allowed.', 405);
        }
        return match ($endpoint) {
            Endpoint::SETTINGS=>$method === Verb::GET ? $this->settings($site) : $this->update($site, $body),
            Endpoint::VERIFICATION_FILE=>new JsonObject(['verificationFile' => match ($method) {
                Verb::GET=>$this->verification->state(),Verb::POST=>$this->verification->configure($body->string('verificationFileToken')),Verb::DELETE=>$this->verification->remove(),default=>throw new DomainError('veratag_method', 'Method not allowed.', 405)
            }]),
            Endpoint::PULL_SYNCHRONIZATION_STATUS=>$this->pull->status($site),Endpoint::PULL_SYNCHRONIZATION_RUN=>$this->pull->run($site),
            Endpoint::RAW_DISCLOSURES=>$this->snapshots->raw($site),
            Endpoint::CONTENT_OVERVIEW=>$this->content->page($site, $request->contentQuery()),Endpoint::CONTENT_OVERVIEW_PAGE_URLS=>$this->content->pageUrls($site),
            Endpoint::RENDER_SCRIPT_SYNC_STATUS=>$this->renderers->status($site),Endpoint::RENDER_SCRIPT_SYNC_PULL=>$this->render($site),
            Endpoint::PUSH_API=>match ($method) {
                Verb::GET=>$this->push->status($site),Verb::PUT=>$this->push->configure($site),Verb::DELETE=>$this->push->remove($site),default=>throw new DomainError('veratag_method', 'Method not allowed.', 405)
            },
            Endpoint::PUSH_API_ENABLED=>$this->push->enable($site, $body->boolean('enabled')),Endpoint::PUSH_API_RECENT=>$this->receipts->page($site, $request->number('pageNumber', 1, 1000000), $request->number('pageSize', 5, 200)),
            Endpoint::VISITOR_DISCLOSURE_LANGUAGE_SETTINGS=>$method === Verb::GET ? $this->settings->get($site)->language->json() : $this->language($site, $body),Endpoint::UNREGISTER_FROM_CHANNEL=>$this->reset->unregister($site),Endpoint::HOST_SETUP=>$this->setup->repair($site)
        };
    }
    private function update(SiteId $site, JsonObject $body): JsonObject
    {
        $old = $this->settings->get($site);
        $changed = false;
        // Validate every supplied field before any persistent mutation.
        if ($body->has('apiKey')) {
            $body->string('apiKey');
        }
        if ($body->has('apiKey')) {
            $key = trim($body->string('apiKey'));
            if ($key !== $old->apiKey) {
                $this->settings->key($site, $key);
                $changed = true;
            }
        }
        if ($changed) {
            $this->settings->attempt($site, Attempt::initial());
            $this->pull->run($site);
        }return $this->settings($site);
    }
    private function language(SiteId $site, JsonObject $body): JsonObject
    {
        if (LanguageMode::tryFrom($body->string('preferredMode')) === null || Language::tryFrom($body->string('fallbackLanguageBcp47')) === null) {
            throw new DomainError('veratag_language', 'Invalid disclosure language settings.');
        }
        $response = $this->backend->requireSuccess($this->backend->send($this->settings->get($site), Verb::PUT, Endpoints::language(), $body))->json();
        $mode = LanguageMode::tryFrom($response->string('preferredMode'));
        $fallback = Language::tryFrom($response->string('fallbackLanguageBcp47'));
        if ($mode === null || $fallback === null) {
            throw new DomainError('veratag_language', 'Invalid backend language settings.', 502);
        }
        $language = new LanguageSettings($mode, $fallback);
        $this->settings->language($site, $language);
        return $language->json();
    }
    private function render(SiteId $site): JsonObject
    {
        $this->lock->run($site, fn()=>$this->renderers->reconcileAll($site));
        return $this->renderers->status($site);
    }
}

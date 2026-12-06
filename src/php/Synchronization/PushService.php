<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Synchronization;

use VeraTag\ExpressionEngine\Domain\{SiteId,JsonObject,JsonCodec,DomainError,PushInstruction,SnapshotDecoder,LanguageSettings,LanguageMode,Language};
use VeraTag\ExpressionEngine\Persistence\{SettingsRepository,SnapshotRepository,DictionaryRepository,DictionaryKind,ContentRepository,ReceiptRepository,Transaction,SiteLock};
use VeraTag\ExpressionEngine\Serving\RendererReconciler;

final readonly class PushService
{
    public function __construct(private SettingsRepository $settings, private SnapshotRepository $snapshots, private DictionaryRepository $dictionary, private ContentRepository $content, private ReceiptRepository $receipts, private Transaction $transaction, private SiteLock $lock, private SnapshotDecoder $decoder, private RendererReconciler $renderers, private ResetService $reset)
    {
    }
    public function receive(SiteId $site, string $authorization, string $body): PushResult
    {
        return $this->lock->run($site, function () use ($site, $authorization, $body): PushResult {
            $s = $this->settings->get($site);
            if (!$s->pushEnabled) {
                throw new DomainError('veratag_push_api_disabled', 'Push API receiving is disabled.', 403);
            }
            if (preg_match('/\ABearer ([A-Za-z0-9_-]+)\z/iD', $authorization, $match) !== 1 || $s->pushSecret === '' || !hash_equals($s->pushSecret, $match[1])) {
                throw new DomainError('veratag_push_api_unauthorized', 'Invalid push API credential.', 401);
            }
            try {
                $envelope = JsonCodec::object($body);
                $instruction = trim($envelope->string('instruction'));
                $data = $envelope->object('data');
            } catch (DomainError $error) {
                throw new DomainError('veratag_push_api_invalid_payload', 'Push payload must contain string instruction and object data.', 400);
            }
            if ($instruction === '') {
                throw new DomainError('veratag_push_api_invalid_instruction', 'Push instruction is required.', 400);
            }
            $ref = null;
            foreach (['configurationRef','placementRef','textTemplateRef','contentId','channelPublicId'] as $key) {
                if ($data->has($key) && is_string($data->get($key))) {
                    if (trim($data->string($key)) !== '') {
                            $ref = trim($data->string($key));
                            break;
                    }
                }
            }
            if ($ref === null && $instruction === 'WEB_CONTENT_UPSERT' && $data->has('content') && $data->get('content') instanceof JsonObject && $data->object('content')->has('contentId') && is_string($data->object('content')->get('contentId'))) {
                $ref = trim($data->object('content')->string('contentId'));
            }
            if ($ref === '') {
                $ref = null;
            }
            $ok = false;
            $message = null;
            $status = 200;
            try {
                $kind = PushInstruction::tryFrom($instruction);
                if ($kind === null) {
                    throw new DomainError('veratag_push_api_unknown_instruction', 'Unsupported push instruction: ' . $instruction . '.');
                }
                if ($kind === PushInstruction::CHANNEL_DELETE) {
                    $this->reset->reset($site);
                } else {
                    $this->transaction->run(function () use ($site, $kind, $data): void {
                        $before = $this->snapshots->read($site);
                        $this->apply($site, $kind, $data);
                        $this->snapshots->collectDetached($site, $before);
                        $this->snapshots->reconcile($site);
                    });
                    $this->renderers->reconcileAll($site);
                }
                $ok = true;
            } catch (DomainError $error) {
                $message = $error->getMessage();
                $status = $error->httpStatus;
            }
            $this->receipts->append($site, $instruction, $ref, $ok, $message);
            $result = new JsonObject(['ok' => $ok,'instruction' => $instruction,'ref' => $ref]);
            return new PushResult($ok ? $result : $result->with('message', $message), $status);
        });
    }
    private function pageUrl(JsonObject $data): string
    {
        $url = trim($data->string('pageUrl'));
        if ($url === '' || strlen($url) > 3072) {
            throw new DomainError('veratag_push_api_invalid_data', 'Invalid page URL.');
        }
        return $url;
    }

    private function apply(SiteId $site, PushInstruction $kind, JsonObject $data): void
    {
        if (in_array($kind, [PushInstruction::WEB_CONTENT_UPSERT,PushInstruction::WEB_CONFIGURATION_UPSERT], true)) {
            foreach (['textTemplates','placements','configurations'] as $map) {
                if (!$data->has($map)) {
                    continue;
                }
                foreach ($data->object($map)->fields as $ref => $entry) {
                    if (!$entry instanceof JsonObject) {
                        throw new DomainError('veratag_invalid_data', 'Invalid dictionary entry.');
                    }$this->decoder->ref($ref);
                    match ($map) {
                        'textTemplates'=>$this->dictionary->upsertTemplate($site, $ref, $this->decoder->textTemplate($entry)),'placements'=>$this->dictionary->upsertPlacement($site, $ref, $this->decoder->placement($entry)),'configurations'=>$this->dictionary->upsertConfiguration($site, $ref, $this->decoder->configuration($entry))
                    };
                }
            }
        }
        switch ($kind) {
            case PushInstruction::WEB_CONTENT_UPSERT:
                $batch = $this->snapshots->latestBatch($site);
                if ($batch === null) {
                    throw new DomainError('veratag_no_snapshot', 'Complete initial synchronization first.', 409);
                }
                $this->content->upsert($site, $batch->integer('id'), $this->pageUrl($data), $this->decoder->content($data->object('content')));
                break;
            case PushInstruction::WEB_CONTENT_DELETE:
                $this->content->delete($site, $this->pageUrl($data), $this->decoder->ref($data->string('contentId')));
                break;
            case PushInstruction::WEB_CONFIGURATION_UPSERT:
                $this->dictionary->upsertConfiguration($site, $this->decoder->ref($data->string('configurationRef')), $this->decoder->configuration($data->object('configuration')));
                break;
            case PushInstruction::WEB_CONFIGURATION_DELETE:
                $ref = $this->decoder->ref($data->string('configurationRef'));
                $this->dictionary->delete($site, DictionaryKind::CONFIGURATIONS, $ref);
                break;
            case PushInstruction::WEB_PLACEMENT_UPSERT:
                $this->dictionary->upsertPlacement($site, $this->decoder->ref($data->string('placementRef')), $this->decoder->placement($data->object('placement')));
                break;
            case PushInstruction::WEB_PLACEMENT_DELETE:
                $this->dictionary->delete($site, DictionaryKind::PLACEMENTS, $this->decoder->ref($data->string('placementRef')));
                break;
            case PushInstruction::WEB_TEXT_TEMPLATE_UPSERT:
                $this->dictionary->upsertTemplate($site, $this->decoder->ref($data->string('textTemplateRef')), $this->decoder->textTemplate($data->object('textTemplate')));
                break;
            case PushInstruction::WEB_TEXT_TEMPLATE_DELETE:
                $this->dictionary->delete($site, DictionaryKind::TEXT_TEMPLATES, $this->decoder->ref($data->string('textTemplateRef')));
                break;
            case PushInstruction::CHANNEL_UPSERT:
                $s = $this->settings->get($site);
                if ($s->channel === null) {
                    throw new DomainError('veratag_no_snapshot', 'Complete initial synchronization first.', 409);
                }
                $channel = $s->channel->with('displayName', trim($data->string('displayName')));
                $language = $s->language;
                if ($data->has('visitorPreferredDisclosureLanguageMode') || $data->has('visitorFallbackDisclosureLanguageBcp47')) {
                    $mode = LanguageMode::tryFrom($data->string('visitorPreferredDisclosureLanguageMode'));
                    $fallback = Language::tryFrom($data->string('visitorFallbackDisclosureLanguageBcp47'));
                    if ($mode === null || $fallback === null) {
                        throw new DomainError('veratag_invalid_data', 'Invalid visitor language settings.');
                    }
                    $language = new LanguageSettings($mode, $fallback);
                    $channel = $channel->with('visitorPreferredDisclosureLanguageMode', $mode->value)->with('visitorFallbackDisclosureLanguageBcp47', $fallback->value);
                }
                $this->settings->channel($site, $channel, $language);
                break;
            case PushInstruction::CHANNEL_DELETE:
                throw new DomainError('veratag_invalid_data', 'Channel removal must use reset.');
        }
    }
}

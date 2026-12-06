<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class SnapshotDecoder
{
    public function decode(JsonObject $value): Snapshot
    {
        $channel = $value->object('channelDetails');
        $paths = $channel->object('paths');
        foreach (['channelDashboardPath', 'channelDisclosureConfigurationsPath', 'channelDisclosureTextTemplatesPath', 'channelDisclosurePlacementsPath', 'channelContentManagementPath', 'channelSettingsPath'] as $key) {
            $path = $paths->string($key);
            if (!str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, "\\")) {
                throw new DomainError('veratag_invalid_data', 'Invalid channel path.');
            }
        }
        $mode = LanguageMode::tryFrom($channel->string('visitorPreferredDisclosureLanguageMode'));
        $language = Language::tryFrom($channel->string('visitorFallbackDisclosureLanguageBcp47'));
        if ($mode === null || $language === null) {
            throw new DomainError('veratag_invalid_data', 'Invalid visitor language settings.');
        }
        $push = $channel->get('pushApiStatus');
        if ($push !== null) {
            if (!$push instanceof JsonObject) {
                throw new DomainError('veratag_invalid_data', 'Invalid embedded push status.');
            }
            foreach (['configured', 'enabled', 'hasSecret'] as $field) {
                $push->boolean($field);
            }
            foreach (['secretStub', 'lastPushAttemptAt', 'lastPushAttemptStatus', 'lastPushAttemptStatusMessage', 'lastSuccessfulPushAt', 'lastSuccessfulPushMessage'] as $field) {
                $push->nullableString($field);
            }
        }
        $configurations = [];
        foreach ($value->object('configurations')->fields as $ref => $data) {
            $configurations[$this->ref($ref)] = $this->configuration($this->object($data));
        }
        $placements = [];
        foreach ($value->object('placements')->fields as $ref => $data) {
            $placements[$this->ref($ref)] = $this->placement($this->object($data));
        }
        $templates = [];
        foreach ($value->object('textTemplates')->fields as $ref => $data) {
            $templates[$this->ref($ref)] = $this->textTemplate($this->object($data));
        }
        $pages = [];
        $seenPages = [];
        foreach ($value->list('pages')->values as $data) {
            $data = $this->object($data);
            $url = $data->string('pageUrl');
            if ($url === '' || strlen($url) > 3072 || isset($seenPages[$url])) {
                throw new DomainError('veratag_invalid_data', 'Invalid or duplicate page URL.');
            }
            $seenPages[$url] = true;
            $items = [];
            $seen = [];
            foreach ($data->list('content')->values as $item) {
                $content = $this->content($this->object($item));
                if (isset($seen[$content->contentId])) {
                    throw new DomainError('veratag_invalid_data', 'Duplicate content identifier.');
                }
                $seen[$content->contentId] = true;
                $items[] = $content;
            }
            $pages[] = new Page($url, $items);
        }
        return new Snapshot(new ChannelDetails($channel->nullableString('displayName'), $paths, $mode, $language, $push), $configurations, $placements, $templates, $pages, $value);
    }

    public function configuration(JsonObject $value): Configuration
    {
        $refs = [];
        foreach ($value->list('placementRefs')->values as $ref) {
            if (!is_string($ref)) {
                throw new DomainError('veratag_invalid_data', 'Invalid placement reference.');
            }
            $refs[] = $this->ref($ref);
        }
        $slots = [];
        foreach ($value->object('slots')->fields as $slot => $languages) {
            $slots[$slot] = [];
            foreach ($this->object($languages)->fields as $language => $data) {
                $item = $this->object($data);
                if ($item->has('custom') === $item->has('templateRef')) {
                    throw new DomainError('veratag_invalid_data', 'Slot must contain custom or templateRef.');
                }
                $slots[$slot][$language] = $item->has('custom') ? new SlotValue($item->string('custom'), null) : new SlotValue(null, $this->ref($item->string('templateRef')));
            }
        }
        return new Configuration($value->string('name'), $this->issues($value->list('issues')), $refs, $slots, $value);
    }

    public function placement(JsonObject $value): Placement
    {
        $schema = $value->object('schema');
        $script = $value->object('renderScript');
        return new Placement($value->string('name'), $this->issues($value->list('issues')), $schema->string('schemaName'), $schema->string('schemaVersion'), new ScriptRequirement($script->string('fileName'), $script->string('scriptReleaseVersion')), $value->object('rawParams'), $this->strings($value->object('slotBindings')), $value);
    }

    public function textTemplate(JsonObject $value): TextTemplate
    {
        return new TextTemplate($value->string('name'), $this->issues($value->list('issues')), $this->strings($value->object('texts')), $value);
    }

    public function content(JsonObject $value): ContentItem
    {
        $ref = $value->nullableString('configurationRef');
        if ($ref !== null) {
            $this->ref($ref);
        }
        return new ContentItem($this->ref($value->string('contentId')), $value->string('contentType'), $value->string('contentHtmlTag'), $value->get('contentDisplay'), $value->nullableString('disclosureType'), $ref, $value->nullableBoolean('shouldBeDisclosed'), $this->issues($value->list('issues')), $value);
    }

    /** @return list<Issue> */
    private function issues(JsonList $value): array
    {
        $issues = [];
        foreach ($value->values as $item) {
            $issue = $this->object($item);
            $issues[] = new Issue($issue->nullableInteger('id'), $issue->string('reason'), $issue->string('impact'), $issue->string('message'), $issue->nullableString('detectedAt'));
        }
        return $issues;
    }

    /** @return array<string,string> */
    private function strings(JsonObject $object): array
    {
        $out = [];
        foreach ($object->fields as $key => $value) {
            if (!is_string($value)) {
                throw new DomainError('veratag_invalid_data', 'Expected string map.');
            }
            $out[$key] = $value;
        }
        return $out;
    }

    public function ref(string $ref): string
    {
        if (trim($ref) === '' || strlen($ref) > 191 || preg_match('/[\x00-\x1f]/', $ref) === 1) {
            throw new DomainError('veratag_invalid_data', 'Invalid reference.');
        }
        return $ref;
    }

    private function object(JsonObject|JsonList|string|int|float|bool|null $value): JsonObject
    {
        if (!$value instanceof JsonObject) {
            throw new DomainError('veratag_invalid_data', 'Expected object.');
        }
        return $value;
    }
}

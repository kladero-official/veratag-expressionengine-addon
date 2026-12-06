<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class LanguageSettings
{
    public function __construct(
        public ?LanguageMode $mode,
        public ?Language $fallback,
    ) {
    }

    public function json(): JsonObject
    {
        return new JsonObject(['preferredMode' => $this->mode === null ? '' : $this->mode->value, 'fallbackLanguageBcp47' => $this->fallback === null ? '' : $this->fallback->value, 'hasBeenSynced' => $this->mode !== null && $this->fallback !== null]);
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class Settings
{
    public function __construct(
        public string $apiKey,
        public string $pushSecret,
        public bool $pushEnabled,
        public bool $connectedEver,
        public ?JsonObject $channel,
        public LanguageSettings $language,
        public Attempt $attempt,
        public ?string $lastPushReceived,
    ) {
    }
}

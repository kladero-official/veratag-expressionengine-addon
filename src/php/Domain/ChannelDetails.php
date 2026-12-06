<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class ChannelDetails
{
    public function __construct(
        public ?string $displayName,
        public JsonObject $paths,
        public LanguageMode $mode,
        public Language $fallback,
        public ?JsonObject $pushApiStatus,
    ) {
    }
}

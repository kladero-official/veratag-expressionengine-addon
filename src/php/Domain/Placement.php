<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class Placement
{
    /**
     * @param list<Issue> $issues
     * @param array<string,string> $slotBindings
     */
    public function __construct(
        public string $name,
        public array $issues,
        public string $schemaName,
        public string $schemaVersion,
        public ScriptRequirement $renderScript,
        public JsonObject $rawParams,
        public array $slotBindings,
        public JsonObject $wire,
    ) {
    }
}

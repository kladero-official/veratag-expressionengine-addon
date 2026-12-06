<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class Issue
{
    public function __construct(
        public ?int $id,
        public string $reason,
        public string $impact,
        public string $message,
        public ?string $detectedAt,
    ) {
    }

    public function json(): JsonObject
    {
        return new JsonObject(['id' => $this->id, 'reason' => $this->reason, 'impact' => $this->impact, 'message' => $this->message, 'detectedAt' => $this->detectedAt]);
    }
}

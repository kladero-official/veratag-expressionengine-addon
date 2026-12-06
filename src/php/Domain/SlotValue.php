<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class SlotValue
{
    public function __construct(
        public ?string $custom,
        public ?string $templateRef,
    ) {
    }
}

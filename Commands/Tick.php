<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Commands;

use ExpressionEngine\Cli\Cli;
use VeraTag\ExpressionEngine\Bootstrap\Services;
use VeraTag\ExpressionEngine\Domain\DomainError;

final class Tick extends Cli
{
    public $signature = 'veratag:tick';
    public $description = 'Run due vera[tag] synchronization jobs.';
    public function handle(): void
    {
        try {
            $services = new Services();
            foreach ($services->jobs->tick($services->host->site()) as $message) {
                $this->info($message);
            }
        } catch (DomainError $error) {
            $this->error($error->getMessage());
        }
    }
}

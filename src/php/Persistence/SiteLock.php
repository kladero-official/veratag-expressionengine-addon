<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Host\Database;
use VeraTag\ExpressionEngine\Domain\SiteId;
use VeraTag\ExpressionEngine\Domain\DomainError;

final readonly class SiteLock
{
    public function __construct(private Database $db)
    {
    }

    /** @template T
     * @param callable(): T $work
     * @return T
     */
    public function run(SiteId $site, callable $work)
    {
        $name = hash('sha256', $this->db->table('settings') . ':' . $site->value);
        $rows = $this->db->rows('SELECT GET_LOCK(?, 10) AS acquired', [$name]);
        if (Database::integer($rows[0]['acquired'] ?? null) !== 1) {
            throw new DomainError('veratag_busy', 'Synchronization is already running.', 409);
        }
        try {
            return $work();
        } finally {
            $this->db->rows('SELECT RELEASE_LOCK(?) AS released', [$name]);
        }
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Host\Database;
use VeraTag\ExpressionEngine\Domain\{SiteId,JobKind};

final readonly class JobRepository
{
    public function __construct(private Database $db)
    {
    }

    public function ensure(SiteId $site): void
    {
        foreach (JobKind::cases() as $job) {
            $this->db->execute('INSERT IGNORE INTO ' . $this->db->table('jobs') . ' (site_id,job,due_at) VALUES (?,?,UTC_TIMESTAMP())', [$site->value,$job->value]);
        }
    }

    public function claim(SiteId $site, JobKind $job, \DateTimeImmutable $now): ?Lease
    {
        $this->ensure($site);
        $token = bin2hex(random_bytes(32));
        $this->db->execute('UPDATE ' . $this->db->table('jobs') . ' SET lease_token=?,lease_until=? WHERE site_id=? AND job=? AND due_at<=? AND (lease_until IS NULL OR lease_until<=?)', [$token,$now->modify('+15 minutes')->format('Y-m-d H:i:s'),$site->value,$job->value,$now->format('Y-m-d H:i:s'),$now->format('Y-m-d H:i:s')]);
        $rows = $this->db->rows('SELECT lease_token FROM ' . $this->db->table('jobs') . ' WHERE site_id=? AND job=?', [$site->value,$job->value]);
        return ($rows[0]['lease_token'] ?? null) === $token ? new Lease($site, $job, $token) : null;
    }

    public function complete(Lease $lease, \DateTimeImmutable $due): void
    {
        $this->db->execute('UPDATE ' . $this->db->table('jobs') . ' SET due_at=?,lease_token=NULL,lease_until=NULL WHERE site_id=? AND job=? AND lease_token=?', [$due->format('Y-m-d H:i:s'),$lease->site->value,$lease->job->value,$lease->token]);
    }

    public function reschedule(SiteId $site, JobKind $job): void
    {
        $this->ensure($site);
        $this->db->execute('UPDATE ' . $this->db->table('jobs') . ' SET due_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 2700 SECOND) WHERE site_id=? AND job=?', [$site->value,$job->value]);
    }

    public function heartbeat(SiteId $site, \DateTimeImmutable $now): void
    {
        $this->ensure($site);
        $this->db->execute('UPDATE ' . $this->db->table('jobs') . ' SET last_tick=? WHERE site_id=?', [$now->format('Y-m-d H:i:s'),$site->value]);
    }

    public function due(SiteId $site, JobKind $job): ?string
    {
        $rows = $this->db->rows('SELECT due_at FROM ' . $this->db->table('jobs') . ' WHERE site_id=? AND job=?', [$site->value,$job->value]);
        return $rows === [] ? null : (new \DateTimeImmutable(Database::text($rows[0], 'due_at'), new \DateTimeZone('UTC')))->format(DATE_ATOM);
    }

    public function resetSchedule(SiteId $site): void
    {
        $this->ensure($site);
        $this->db->execute('UPDATE ' . $this->db->table('jobs') . ' SET due_at=UTC_TIMESTAMP(),lease_token=NULL,lease_until=NULL WHERE site_id=?', [$site->value]);
    }

    public function recentHeartbeat(SiteId $site): bool
    {
        $rows = $this->db->rows('SELECT site_id FROM ' . $this->db->table('jobs') . ' WHERE site_id=? AND last_tick>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 MINUTE)', [$site->value]);
        return $rows !== [];
    }
}

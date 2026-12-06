<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Persistence;

use VeraTag\ExpressionEngine\Domain\DomainError;
use VeraTag\ExpressionEngine\Host\ExpressionEngine;

final readonly class Transaction
{
    /** @template T
     * @param callable(): T $work
     * @return T
     */
    public function run(callable $work)
    {
        if (ExpressionEngine::driverCall('trans_begin') === false) {
            throw new DomainError('veratag_storage', 'Cannot start transaction.', 500);
        }
        try {
            $result = $work();
            if (ExpressionEngine::database()->trans_status() === false || ExpressionEngine::driverCall('trans_commit') === false) {
                throw new DomainError('veratag_storage', 'Transaction failed.', 500);
            }
            return $result;
        } catch (\Throwable $error) {
            ExpressionEngine::driverCall('trans_rollback');
            throw $error;
        }
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Host;

use VeraTag\ExpressionEngine\Domain\DomainError;

final readonly class Database
{
    /** @param list<string|int|bool|null> $params
     * @return list<array<string,string|int|float|bool|null>>
     */
    public function rows(string $sql, array $params = []): array
    {
        $result = ExpressionEngine::database()->query($sql, $params);
        if (!is_object($result) || !method_exists($result, 'result_array')) {
            throw new DomainError('veratag_storage', 'Database read failed.', 500);
        }
        return $this->decodeRows($result->result_array());
    }

    /** @param list<string|int|bool|null> $params */
    public function execute(string $sql, array $params = []): void
    {
        if (ExpressionEngine::database()->query($sql, $params) === false) {
            throw new DomainError('veratag_storage', 'Database write failed.', 500);
        }
    }

    public function table(string $suffix): string
    {
        $name = ExpressionEngine::driverCall('dbprefix', 'veratag_' . $suffix);
        if (!is_string($name) || preg_match('/\A[A-Za-z0-9_]+\z/D', $name) !== 1) {
            throw new DomainError('veratag_storage', 'Invalid database table prefix.', 500);
        }
        return '`' . $name . '`';
    }

    public function insertId(): int
    {
        return self::integer(ExpressionEngine::driverCall('insert_id'));
    }

    // Native database values may be numeric strings or integers.
    public static function integer(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value) && filter_var($value, FILTER_VALIDATE_INT) !== false) {
            return (int) $value;
        }
        throw new DomainError('veratag_storage', 'Invalid database integer.', 500);
    }

    /** @param array<string,string|int|float|bool|null> $row */
    public static function text(array $row, string $key): string
    {
        $value = $row[$key] ?? null;
        if (!is_string($value)) {
            throw new DomainError('veratag_storage', 'Invalid database text.', 500);
        }
        return $value;
    }

    /** @param array<string,string|int|float|bool|null> $row */
    public static function nullableText(array $row, string $key): ?string
    {
        if (!array_key_exists($key, $row)) {
            throw new DomainError('veratag_storage', 'Missing database field.', 500);
        }
        return $row[$key] === null ? null : self::text($row, $key);
    }

    /**
     * Native database driver result is untyped at this boundary.
     * @return list<array<string,string|int|float|bool|null>>
     */
    private function decodeRows(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new DomainError('veratag_storage', 'Invalid database result.', 500);
        }
        $rows = [];
        foreach ($value as $row) {
            if (!is_array($row)) {
                throw new DomainError('veratag_storage', 'Invalid database row.', 500);
            }
            $decoded = [];
            foreach ($row as $key => $field) {
                if (!is_string($key) || (!is_scalar($field) && $field !== null)) {
                    throw new DomainError('veratag_storage', 'Invalid database field.', 500);
                }
                $decoded[$key] = $field;
            }
            $rows[] = $decoded;
        }
        return $rows;
    }
}
